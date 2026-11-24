import hashlib
import hmac
import ipaddress
from datetime import datetime, timedelta, timezone
from fastapi import HTTPException, Request
from sqlalchemy import select
from sqlalchemy.orm import Session
from .config import settings
from .models import ActivityLog, AuthSession, IPBlock, SecurityFlag, User

IDLE_SESSION_SECONDS = 15 * 60
IP_FAILURE_WINDOW_SECONDS = 10 * 60
IP_FAILURE_THRESHOLD = 10
IP_BLOCK_SECONDS = 10 * 60
LOCKOUT_SECONDS = (15, 30, 60)
ACCOUNT_FAILURE_WINDOW_SECONDS = 24 * 60 * 60


def utc_now() -> datetime:
    return datetime.now(timezone.utc)


def _aware(value: datetime) -> datetime:
    return value.replace(tzinfo=timezone.utc) if value.tzinfo is None else value


def keyed_hash(value: str) -> str:
    key = settings.jwt_secret_key.encode("utf-8")
    return hmac.new(key, value.encode("utf-8"), hashlib.sha256).hexdigest()


def normalized_answer(value: str) -> str:
    return " ".join(value.strip().casefold().split())


def client_ip(request: Request) -> str:
    peer = request.client.host if request.client else "unknown"
    try:
        peer_ip = ipaddress.ip_address(peer)
    except ValueError:
        return peer
    trusted = []
    for item in settings.trusted_proxy_ips.split(","):
        item = item.strip()
        if not item:
            continue
        try:
            trusted.append(ipaddress.ip_network(item, strict=False))
        except ValueError:
            continue
    if not any(peer_ip in network for network in trusted):
        return peer_ip.compressed
    forwarded = request.headers.get("x-forwarded-for", "")
    chain = []
    for item in forwarded.split(","):
        try:
            chain.append(ipaddress.ip_address(item.strip()))
        except ValueError:
            return peer_ip.compressed
    chain.append(peer_ip)
    while chain and any(chain[-1] in network for network in trusted):
        chain.pop()
    return chain[-1].compressed if chain else peer_ip.compressed


def log_security_event(db: Session, event: str, *, user_id: int | None = None,
                       subject: str | None = None, ip: str | None = None,
                       details: str = "") -> None:
    db.add(ActivityLog(
        user_id=user_id,
        event_type=event,
        subject_hash=keyed_hash(subject) if subject else None,
        ip_hash=keyed_hash("ip:" + ip) if ip else None,
        details=details[:500],
    ))


def _flag(db: Session, scope: str, subject_hash: str) -> SecurityFlag | None:
    return db.scalar(select(SecurityFlag).where(
        SecurityFlag.scope == scope,
        SecurityFlag.subject_hash == subject_hash,
    ).with_for_update())


def _active_until(value: datetime | None, now: datetime) -> int:
    if value is None:
        return 0
    return max(0, int((_aware(value) - now).total_seconds() + 0.999))


def _raise_locked(*, seconds: int, kind: str, forgot_available: bool = False) -> None:
    raise HTTPException(
        status_code=423,
        detail="Too many failed sign-in attempts. Try again after the countdown.",
        headers={
            "Retry-After": str(seconds),
            "X-Lockout-Seconds": str(seconds),
            "X-Lockout-Type": kind,
            "X-Forgot-Password-Available": "true" if forgot_available else "false",
            "Access-Control-Expose-Headers": "Retry-After, X-Lockout-Seconds, X-Lockout-Type, X-Forgot-Password-Available",
        },
    )


def assert_authentication_allowed(db: Session, request: Request, identifier: str) -> tuple[str, str]:
    now = utc_now()
    ip = client_ip(request)
    ip_hash = keyed_hash("ip:" + ip)
    block = db.scalar(select(IPBlock).where(IPBlock.ip_hash == ip_hash).with_for_update())
    remaining = _active_until(block.blocked_until, now) if block else 0
    if remaining:
        _raise_locked(seconds=remaining, kind="ip", forgot_available=False)
    account = db.scalar(select(User).where(
        (User.email == identifier.lower()) | (User.username == identifier.lower())
    ))
    account_key = f"user:{account.id}" if account else "identifier:" + identifier.casefold()
    account_hash = keyed_hash(account_key)
    account_flag = _flag(db, "account_login", account_hash)
    remaining = _active_until(account_flag.locked_until, now) if account_flag else 0
    if remaining:
        _raise_locked(seconds=remaining, kind="account", forgot_available=bool(account_flag and account_flag.failed_count >= 2))
    return ip, account_key


def record_login_failure(db: Session, *, ip: str, account_key: str, user: User | None) -> None:
    now = utc_now()
    account_hash = keyed_hash(account_key)
    flag = _flag(db, "account_login", account_hash)
    if flag is None:
        flag = SecurityFlag(scope="account_login", subject_hash=account_hash, failed_count=0,
                            lockout_level=0, updated_at=now)
        db.add(flag)
    window_start = _aware(flag.failure_window_start) if flag.failure_window_start else None
    if window_start is None or (now - window_start).total_seconds() >= ACCOUNT_FAILURE_WINDOW_SECONDS:
        flag.failed_count = 0
        flag.lockout_level = 0
        flag.failure_window_start = now
    flag.failed_count += 1
    flag.updated_at = now
    lock_seconds = 0
    if flag.failed_count % 3 == 0:
        flag.lockout_level = min(3, flag.lockout_level + 1)
        lock_seconds = LOCKOUT_SECONDS[flag.lockout_level - 1]
        flag.locked_until = now + timedelta(seconds=lock_seconds)
    log_security_event(db, "login_failed", user_id=user.id if user else None,
                       subject=account_key, ip=ip)

    ip_hash = keyed_hash("ip:" + ip)
    ip_flag = _flag(db, "ip_login", ip_hash)
    if ip_flag is None:
        ip_flag = SecurityFlag(scope="ip_login", subject_hash=ip_hash, failed_count=0,
                               lockout_level=0, updated_at=now)
        db.add(ip_flag)
    ip_start = _aware(ip_flag.failure_window_start) if ip_flag.failure_window_start else None
    if ip_start is None or (now - ip_start).total_seconds() >= IP_FAILURE_WINDOW_SECONDS:
        ip_flag.failed_count = 0
        ip_flag.failure_window_start = now
    ip_flag.failed_count += 1
    ip_flag.updated_at = now
    if ip_flag.failed_count >= IP_FAILURE_THRESHOLD:
        until = now + timedelta(seconds=IP_BLOCK_SECONDS)
        block = db.scalar(select(IPBlock).where(IPBlock.ip_hash == ip_hash).with_for_update())
        if block is None:
            block = IPBlock(ip_hash=ip_hash, blocked_until=until, created_at=now)
            db.add(block)
        else:
            block.blocked_until = until
            block.created_at = now
        log_security_event(db, "ip_blocked", user_id=user.id if user else None,
                           subject=account_key, ip=ip, details="10 failed authentication attempts in 10 minutes")
    db.commit()
    if ip_flag.failed_count >= IP_FAILURE_THRESHOLD:
        _raise_locked(seconds=IP_BLOCK_SECONDS, kind="ip", forgot_available=flag.failed_count >= 2)
    if lock_seconds:
        _raise_locked(seconds=lock_seconds, kind="account", forgot_available=flag.failed_count >= 2)


def record_login_success(db: Session, *, ip: str, account_key: str, user: User) -> None:
    flag = _flag(db, "account_login", keyed_hash(account_key))
    if flag:
        flag.failed_count = 0
        flag.lockout_level = 0
        flag.failure_window_start = None
        flag.locked_until = None
        flag.updated_at = utc_now()
    log_security_event(db, "login_succeeded", user_id=user.id, subject=account_key, ip=ip)
    db.commit()


def create_session(db: Session, user: User) -> AuthSession:
    now = utc_now()
    session = AuthSession(user_id=user.id, created_at=now, last_activity_at=now)
    db.add(session)
    db.commit()
    db.refresh(session)
    return session


def check_and_touch_session(db: Session, session_id: str, user_id: int) -> AuthSession | None:
    session = db.get(AuthSession, session_id)
    now = utc_now()
    if session is None or session.user_id != user_id or session.revoked_at is not None:
        return None
    if (now - _aware(session.last_activity_at)).total_seconds() >= IDLE_SESSION_SECONDS:
        session.revoked_at = now
        db.commit()
        return None
    session.last_activity_at = now
    db.commit()
    return session
