-- BoardMap Security disposable PostgreSQL schema and demo seed dump.
-- Generated from Backend/app/models.py; this is not a production backup.
-- Target only the independent boardmap_security_db database.
-- Schema is marked at Alembic head (0008_email_verification).


CREATE TABLE users (
	id SERIAL NOT NULL, 
	full_name VARCHAR(152) NOT NULL, 
	username VARCHAR(20) NOT NULL, 
	email VARCHAR(254) NOT NULL, 
	contact_number VARCHAR(32), 
	profile_photo_path VARCHAR(300), 
	password_hash VARCHAR(255) NOT NULL, 
	role VARCHAR(16) NOT NULL, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	email_verified_at TIMESTAMP WITH TIME ZONE, 
	PRIMARY KEY (id), 
	CONSTRAINT ck_users_username_length CHECK (length(username) BETWEEN 6 AND 20)
)


CREATE UNIQUE INDEX ix_users_email ON users (email)
CREATE UNIQUE INDEX ix_users_username ON users (username)

CREATE TABLE security_flags (
	id SERIAL NOT NULL, 
	scope VARCHAR(32) NOT NULL, 
	subject_hash VARCHAR(64) NOT NULL, 
	failed_count INTEGER NOT NULL, 
	failure_window_start TIMESTAMP WITH TIME ZONE, 
	lockout_level INTEGER NOT NULL, 
	locked_until TIMESTAMP WITH TIME ZONE, 
	updated_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id), 
	CONSTRAINT uq_security_flag_scope_subject UNIQUE (scope, subject_hash)
)


CREATE INDEX ix_security_flags_scope ON security_flags (scope)
CREATE INDEX ix_security_flags_subject_hash ON security_flags (subject_hash)

CREATE TABLE ip_blocks (
	id SERIAL NOT NULL, 
	ip_hash VARCHAR(64) NOT NULL, 
	ip_address VARCHAR(45) NOT NULL, 
	blocked_until TIMESTAMP WITH TIME ZONE NOT NULL, 
	reason VARCHAR(120) NOT NULL, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id)
)


CREATE UNIQUE INDEX ix_ip_blocks_ip_hash ON ip_blocks (ip_hash)
CREATE INDEX ix_ip_blocks_blocked_until ON ip_blocks (blocked_until)

CREATE TABLE boarding_houses (
	id SERIAL NOT NULL, 
	owner_id INTEGER NOT NULL, 
	name VARCHAR(160) NOT NULL, 
	location VARCHAR(240) NOT NULL, 
	description TEXT NOT NULL, 
	price NUMERIC(10, 2) NOT NULL, 
	available_rooms INTEGER NOT NULL, 
	room_type VARCHAR(40) NOT NULL, 
	amenities TEXT NOT NULL, 
	rules TEXT NOT NULL, 
	curfew_details TEXT NOT NULL, 
	safety_features TEXT NOT NULL, 
	utility_details TEXT NOT NULL, 
	gender_policy VARCHAR(100) NOT NULL, 
	deposit_terms TEXT NOT NULL, 
	campus_distance_km NUMERIC(8, 2), 
	status VARCHAR(20) NOT NULL, 
	rejection_reason TEXT, 
	latitude NUMERIC(10, 7), 
	longitude NUMERIC(10, 7), 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(owner_id) REFERENCES users (id) ON DELETE CASCADE
)


CREATE INDEX ix_boarding_houses_name ON boarding_houses (name)
CREATE INDEX ix_boarding_houses_owner_id ON boarding_houses (owner_id)
CREATE INDEX ix_boarding_houses_location ON boarding_houses (location)
CREATE INDEX ix_boarding_houses_status ON boarding_houses (status)

CREATE TABLE issue_reports (
	id SERIAL NOT NULL, 
	reference_number VARCHAR(24) NOT NULL, 
	user_id INTEGER NOT NULL, 
	category VARCHAR(60) NOT NULL, 
	subject VARCHAR(100) NOT NULL, 
	description TEXT NOT NULL, 
	attachment_path VARCHAR(300), 
	attachment_filename VARCHAR(160), 
	status VARCHAR(20) NOT NULL, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	updated_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	resolved_at TIMESTAMP WITH TIME ZONE, 
	PRIMARY KEY (id), 
	CONSTRAINT ck_issue_reports_status CHECK (status IN ('Pending', 'Under Review', 'Resolved', 'Rejected')), 
	FOREIGN KEY(user_id) REFERENCES users (id) ON DELETE RESTRICT
)


CREATE UNIQUE INDEX ix_issue_reports_reference_number ON issue_reports (reference_number)
CREATE INDEX ix_issue_reports_status_created ON issue_reports (status, created_at)
CREATE INDEX ix_issue_reports_user_created ON issue_reports (user_id, created_at)
CREATE INDEX ix_issue_reports_status ON issue_reports (status)
CREATE INDEX ix_issue_reports_user_id ON issue_reports (user_id)
CREATE INDEX ix_issue_reports_created_at ON issue_reports (created_at)
CREATE INDEX ix_issue_reports_category ON issue_reports (category)

CREATE TABLE answers (
	id SERIAL NOT NULL, 
	user_id INTEGER NOT NULL, 
	question_key VARCHAR(64) NOT NULL, 
	answer_hash VARCHAR(255) NOT NULL, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id), 
	CONSTRAINT uq_answer_user_question UNIQUE (user_id, question_key), 
	FOREIGN KEY(user_id) REFERENCES users (id) ON DELETE CASCADE
)


CREATE INDEX ix_answers_user_id ON answers (user_id)

CREATE TABLE otps (
	id SERIAL NOT NULL, 
	subject_hash VARCHAR(64) NOT NULL, 
	user_id INTEGER, 
	purpose VARCHAR(32) NOT NULL, 
	otp_hash VARCHAR(64) NOT NULL, 
	expires_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	consumed_at TIMESTAMP WITH TIME ZONE, 
	attempts INTEGER NOT NULL, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(user_id) REFERENCES users (id) ON DELETE CASCADE
)


CREATE INDEX ix_otps_user_id ON otps (user_id)
CREATE INDEX ix_otps_subject_hash ON otps (subject_hash)
CREATE INDEX ix_otps_expires_at ON otps (expires_at)
CREATE INDEX ix_otps_subject_purpose_created ON otps (subject_hash, purpose, created_at)

CREATE TABLE activity_log (
	id SERIAL NOT NULL, 
	user_id INTEGER, 
	event_type VARCHAR(64) NOT NULL, 
	subject_hash VARCHAR(64), 
	ip_hash VARCHAR(64), 
	details VARCHAR(500) NOT NULL, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(user_id) REFERENCES users (id) ON DELETE SET NULL
)


CREATE INDEX ix_activity_log_subject_hash ON activity_log (subject_hash)
CREATE INDEX ix_activity_log_ip_hash ON activity_log (ip_hash)
CREATE INDEX ix_activity_log_user_id ON activity_log (user_id)
CREATE INDEX ix_activity_log_event_type ON activity_log (event_type)
CREATE INDEX ix_activity_log_created_at ON activity_log (created_at)

CREATE TABLE password_history (
	id SERIAL NOT NULL, 
	user_id INTEGER NOT NULL, 
	password_hash VARCHAR(255) NOT NULL, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(user_id) REFERENCES users (id) ON DELETE CASCADE
)


CREATE INDEX ix_password_history_user_id ON password_history (user_id)

CREATE TABLE auth_sessions (
	id VARCHAR(36) NOT NULL, 
	user_id INTEGER NOT NULL, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	last_activity_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	revoked_at TIMESTAMP WITH TIME ZONE, 
	PRIMARY KEY (id), 
	FOREIGN KEY(user_id) REFERENCES users (id) ON DELETE CASCADE
)


CREATE INDEX ix_auth_sessions_user_id ON auth_sessions (user_id)
CREATE INDEX ix_auth_sessions_last_activity_at ON auth_sessions (last_activity_at)

CREATE TABLE favorites (
	id SERIAL NOT NULL, 
	user_id INTEGER NOT NULL, 
	boarding_house_id INTEGER NOT NULL, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id), 
	CONSTRAINT uq_favorite_user_house UNIQUE (user_id, boarding_house_id), 
	FOREIGN KEY(user_id) REFERENCES users (id) ON DELETE CASCADE, 
	FOREIGN KEY(boarding_house_id) REFERENCES boarding_houses (id) ON DELETE CASCADE
)


CREATE INDEX ix_favorites_user_id ON favorites (user_id)
CREATE INDEX ix_favorites_boarding_house_id ON favorites (boarding_house_id)

CREATE TABLE inquiries (
	id SERIAL NOT NULL, 
	boarding_house_id INTEGER NOT NULL, 
	renter_id INTEGER NOT NULL, 
	message TEXT NOT NULL, 
	response TEXT, 
	status VARCHAR(16) NOT NULL, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	updated_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(boarding_house_id) REFERENCES boarding_houses (id) ON DELETE CASCADE, 
	FOREIGN KEY(renter_id) REFERENCES users (id) ON DELETE CASCADE
)


CREATE INDEX ix_inquiries_status ON inquiries (status)
CREATE INDEX ix_inquiries_renter_id ON inquiries (renter_id)
CREATE INDEX ix_inquiries_boarding_house_id ON inquiries (boarding_house_id)

CREATE TABLE house_images (
	id SERIAL NOT NULL, 
	boarding_house_id INTEGER NOT NULL, 
	uploaded_by INTEGER NOT NULL, 
	relative_path VARCHAR(300) NOT NULL, 
	content_type VARCHAR(40) NOT NULL, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(boarding_house_id) REFERENCES boarding_houses (id) ON DELETE CASCADE, 
	FOREIGN KEY(uploaded_by) REFERENCES users (id) ON DELETE CASCADE, 
	UNIQUE (relative_path)
)


CREATE INDEX ix_house_images_uploaded_by ON house_images (uploaded_by)
CREATE INDEX ix_house_images_boarding_house_id ON house_images (boarding_house_id)

CREATE TABLE listing_moderation_events (
	id SERIAL NOT NULL, 
	boarding_house_id INTEGER NOT NULL, 
	moderator_id INTEGER NOT NULL, 
	previous_status VARCHAR(20) NOT NULL, 
	status VARCHAR(20) NOT NULL, 
	reason TEXT, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(boarding_house_id) REFERENCES boarding_houses (id) ON DELETE CASCADE, 
	FOREIGN KEY(moderator_id) REFERENCES users (id) ON DELETE RESTRICT
)


CREATE INDEX ix_listing_moderation_events_moderator_id ON listing_moderation_events (moderator_id)
CREATE INDEX ix_listing_moderation_events_boarding_house_id ON listing_moderation_events (boarding_house_id)

CREATE TABLE issue_report_messages (
	id SERIAL NOT NULL, 
	report_id INTEGER NOT NULL, 
	sender_id INTEGER NOT NULL, 
	message TEXT NOT NULL, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(report_id) REFERENCES issue_reports (id) ON DELETE CASCADE, 
	FOREIGN KEY(sender_id) REFERENCES users (id) ON DELETE RESTRICT
)


CREATE INDEX ix_issue_report_messages_report_created ON issue_report_messages (report_id, created_at)
CREATE INDEX ix_issue_report_messages_created_at ON issue_report_messages (created_at)
CREATE INDEX ix_issue_report_messages_sender_id ON issue_report_messages (sender_id)
CREATE INDEX ix_issue_report_messages_report_id ON issue_report_messages (report_id)

CREATE TABLE issue_report_history (
	id SERIAL NOT NULL, 
	report_id INTEGER NOT NULL, 
	changed_by INTEGER NOT NULL, 
	previous_status VARCHAR(20), 
	new_status VARCHAR(20) NOT NULL, 
	remarks TEXT, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(report_id) REFERENCES issue_reports (id) ON DELETE CASCADE, 
	FOREIGN KEY(changed_by) REFERENCES users (id) ON DELETE RESTRICT
)


CREATE INDEX ix_issue_report_history_report_created ON issue_report_history (report_id, created_at)
CREATE INDEX ix_issue_report_history_report_id ON issue_report_history (report_id)
CREATE INDEX ix_issue_report_history_created_at ON issue_report_history (created_at)
CREATE INDEX ix_issue_report_history_changed_by ON issue_report_history (changed_by)

CREATE TABLE notifications (
	id SERIAL NOT NULL, 
	recipient_id INTEGER NOT NULL, 
	title VARCHAR(120) NOT NULL, 
	message VARCHAR(500) NOT NULL, 
	report_id INTEGER, 
	read_at TIMESTAMP WITH TIME ZONE, 
	created_at TIMESTAMP WITH TIME ZONE NOT NULL, 
	PRIMARY KEY (id), 
	FOREIGN KEY(recipient_id) REFERENCES users (id) ON DELETE CASCADE, 
	FOREIGN KEY(report_id) REFERENCES issue_reports (id) ON DELETE CASCADE
)


CREATE INDEX ix_notifications_recipient_id ON notifications (recipient_id)
CREATE INDEX ix_notifications_created_at ON notifications (created_at)
CREATE INDEX ix_notifications_report_id ON notifications (report_id)
CREATE INDEX ix_notifications_recipient_created ON notifications (recipient_id, created_at)

CREATE TABLE alembic_version (version_num VARCHAR(32) NOT NULL PRIMARY KEY);
INSERT INTO alembic_version (version_num) VALUES ('0008_email_verification');

-- Local demonstration data only. See docs/DEMO_ACCOUNTS.md.
INSERT INTO users (id, full_name, username, email, contact_number, profile_photo_path, password_hash, role, created_at, email_verified_at) VALUES
(1, 'BoardMap Administrator', 'boardmap_admin', 'admin@boardmap.test', NULL, NULL, '$argon2id$v=19$m=65536,t=3,p=4$fXX8ZnUrJU0s3qWo4wdPog$8H1rp2HhurCLtTeZhOGEKnuRb6yynj6NRui+Yiqq1jI', 'admin', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
(2, 'BoardMap Renter', 'boardmap_renter', 'renter@boardmap.test', NULL, NULL, '$argon2id$v=19$m=65536,t=3,p=4$fXX8ZnUrJU0s3qWo4wdPog$8H1rp2HhurCLtTeZhOGEKnuRb6yynj6NRui+Yiqq1jI', 'renter', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
(3, 'BoardMap Owner', 'boardmap_owner', 'owner@boardmap.test', NULL, NULL, '$argon2id$v=19$m=65536,t=3,p=4$fXX8ZnUrJU0s3qWo4wdPog$8H1rp2HhurCLtTeZhOGEKnuRb6yynj6NRui+Yiqq1jI', 'owner', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);
INSERT INTO boarding_houses (id, owner_id, name, location, description, price, available_rooms, room_type, amenities, rules, curfew_details, safety_features, utility_details, gender_policy, deposit_terms, campus_distance_km, status, rejection_reason, latitude, longitude, created_at) VALUES
(1, 3, 'Demo House North', 'Cabadbaran City (sample area)', 'Synthetic listing for local testing; not a real property.', 4500.00, 2, 'Single', 'Water, Wi-Fi', 'Sample rules', 'No curfew specified', 'Sample safety information', 'Utilities negotiable', 'Any', 'Sample terms', NULL, 'Approved', NULL, NULL, NULL, CURRENT_TIMESTAMP),
(2, 3, 'Demo House South', 'Cabadbaran City (sample area)', 'Synthetic listing for local testing; not a real property.', 3500.00, 1, 'Shared', 'Water', 'Sample rules', 'No curfew specified', 'Sample safety information', 'Utilities included', 'Any', 'Sample terms', NULL, 'Approved', NULL, NULL, NULL, CURRENT_TIMESTAMP);
INSERT INTO answers (id, user_id, question_key, answer_hash, created_at) VALUES
(1, 1, 'favorite_color', 'e0de9ef5361436b805ec6e871533e377b06ee601c84fb1ec7c61a7d9f177f778', CURRENT_TIMESTAMP),
(2, 1, 'favorite_food', 'a43c8e8ffe183297991fd1bb6b640c9f62c88e1b67ededdb9826ad3685d518b0', CURRENT_TIMESTAMP),
(3, 1, 'family_nickname', '97a41bdddc0abeef1f0423a530863a8bd5fc60daa42b2a0ca6b2f510bab0aae0', CURRENT_TIMESTAMP),
(4, 2, 'favorite_color', 'd4ac7791f3301e154285f6a781288b3b7a0c92ae09b177c5e526777f9eb7ff2a', CURRENT_TIMESTAMP),
(5, 2, 'favorite_food', '54d7f348bb1798fda211422ad32cb0e0c7d029d0df76ca82f5f1cca9b46cd28a', CURRENT_TIMESTAMP),
(6, 2, 'family_nickname', '7f86c37be55f3521698044fa7fdba0da154fa76f0a1ea8ff3c53e4938bc0037a', CURRENT_TIMESTAMP),
(7, 3, 'favorite_color', '4c0021990ecfa81721ab8f8c217433c6da15b033cd60b73736dca4d8efe3cffd', CURRENT_TIMESTAMP),
(8, 3, 'favorite_food', '4a6218736155cff9b09b702565a31a87ee723ab6446fd18794857c8eca56087f', CURRENT_TIMESTAMP),
(9, 3, 'family_nickname', '066544bae34933d55afe3296669cd9520a175ede21deb2ffa54a0ce960377dc0', CURRENT_TIMESTAMP);

-- Three user records and two synthetic listing records are seeded (five records total).
SELECT setval(pg_get_serial_sequence('users', 'id'), (SELECT MAX(id) FROM users));
SELECT setval(pg_get_serial_sequence('boarding_houses', 'id'), (SELECT MAX(id) FROM boarding_houses));
