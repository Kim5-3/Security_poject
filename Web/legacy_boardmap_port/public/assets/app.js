(() => {
  const form = document.querySelector('#auth-form');
  const status = document.querySelector('#status');
  let csrf = form?.querySelector('[name=csrf_token]')?.value || '';
  let captcha = null;
  let pendingEmail = '';
  let pendingMode = '';
  let lockoutTimer = null;
  const request = async (path, data = {}) => {
    const response = await fetch(`api/${path}`, {
      method: 'POST', headers: {'Content-Type':'application/json','X-CSRF-Token':csrf},
      body: JSON.stringify({...data, csrf_token:csrf})
    });
    const body = response.status === 204 ? {} : await response.json();
    if (!response.ok) throw Object.assign(new Error(body.detail || 'Request failed.'), {body, status:response.status});
    return body;
  };
  const loadCaptcha = async () => {
    const response = await fetch('api/captcha');
    captcha = await response.json();
    document.querySelector('#captcha-image').src = captcha.image;
    form.querySelector('[name=captcha_token]').value = captcha.token;
    form.querySelector('[name=captcha_answer]').value = '';
  };
  document.querySelector('#captcha-refresh')?.addEventListener('click', loadCaptcha);
  if (form) loadCaptcha();
  const questions = {
    q1:'What was the name of your first pet?',q2:'Who was your best friend in elementary school?',
    q3:'Who was your favorite teacher in high school?',q4:"What is your mother's maiden first name?",
    q5:'What street did you live on in Grade 1?',q6:'What was the first song you learned by heart?',
    q7:'What was the name of your elementary school?',q8:'What dish did you cook for the first time?'
  };
  const questionFields = document.querySelector('#question-fields');
  if (questionFields) for (let i=0;i<3;i++) {
    const wrap=document.createElement('div');
    const select=document.createElement('select'); select.name=`question_${i}`; select.required=true;
    select.add(new Option('Choose a question',''));
    Object.entries(questions).forEach(([key,text])=>select.add(new Option(text,key)));
    const answer=document.createElement('input'); answer.name=`answer_${i}`; answer.required=true; answer.minLength=1; answer.maxLength=100; answer.placeholder='Your answer';
    select.addEventListener('change',syncQuestionOptions);
    wrap.append(select,answer); questionFields.append(wrap);
  }
  function syncQuestionOptions(){
    if(!questionFields)return;
    const controls=[...questionFields.querySelectorAll('select')];
    const chosen=new Set(controls.map(item=>item.value).filter(Boolean));
    controls.forEach(item=>[...item.options].forEach(option=>{option.disabled=option.value!==item.value&&chosen.has(option.value);}));
  }
  syncQuestionOptions();  const password=form?.querySelector('[name=password]');
  if(form?.dataset.mode==='register') password?.addEventListener('input',()=>{
    password.setCustomValidity(password.value.length<8?'Use at least 8 characters.':'');
  });
  form?.addEventListener('submit',async event=>{
    event.preventDefault(); status.textContent='';
    const data=Object.fromEntries(new FormData(form).entries());
    data.captcha_token=captcha?.token; data.captcha_answer=data.captcha_answer||'';
    if(form.dataset.mode==='register'){
      data.security_questions=[0,1,2].map(i=>({question_key:data[`question_${i}`],answer:data[`answer_${i}`]}));
      delete data.question_0;delete data.question_1;delete data.question_2;delete data.answer_0;delete data.answer_1;delete data.answer_2;
      data.privacy_consent=!!form.querySelector('[name=privacy_consent]').checked;
      pendingEmail=data.email; pendingMode='email_verification';
    }else{data.identifier=data.identifier||data.email;pendingEmail=data.identifier;pendingMode='login';}
    try{
      const result=await request(form.dataset.mode==='register'?'register':'login',data);
      if(result.otp_required||form.dataset.mode==='register'){
        form.hidden=true;
        document.querySelector('#otp-panel').hidden=false;
        document.querySelector('#otp-status').textContent=result.message||'Check your inbox and spam folder for the code. Email delivery is not confirmed.';
      }else location.href='./';
    }catch(error){
      const lock=error.body?.lockout_seconds;
      const attempts=error.body?.attempts;
      const forgot=document.querySelector('#forgot-help');if(forgot&&Number(attempts)>=2)forgot.hidden=false;
      if(lock){let seconds=Number(lock);const button=form.querySelector('[type=submit]');if(lockoutTimer)clearInterval(lockoutTimer);if(button)button.disabled=true;const tick=()=>{const mm=String(Math.floor(seconds/60)).padStart(2,'0'),ss=String(seconds%60).padStart(2,'0');status.textContent=`${attempts??0} failed attempts. Try again in ${mm}:${ss}.`;if(seconds<=0){clearInterval(lockoutTimer);lockoutTimer=null;if(button)button.disabled=false;status.textContent='Lockout ended. You can try again.';}seconds=Math.max(0,seconds-1);};tick();lockoutTimer=setInterval(tick,1000);}
      else status.textContent=attempts?`${attempts} failed attempts. ${error.message}`:error.message;
      if(error.body?.verification_required){pendingEmail=data.identifier;pendingMode='unverified';form.hidden=true;document.querySelector('#otp-panel').hidden=false;document.querySelector('#otp-status').textContent=error.body.message||error.message;}
      await loadCaptcha();
    }
  });
  document.querySelector('#otp-submit')?.addEventListener('click',async()=>{
    const out=document.querySelector('#otp-status');
    try{
      const result=pendingMode==='login'
        ? await request('login/verify',{otp:document.querySelector('#otp-code').value})
        : await request('email/verify',{email:pendingEmail,otp:document.querySelector('#otp-code').value});
      out.textContent=result.message||'Signed in.';
      if(pendingMode==='login') location.href='dashboard/'+encodeURIComponent(result.user?.role||'renter');
      else if(pendingMode==='unverified'){document.querySelector('#otp-panel').hidden=true;form.hidden=false;status.textContent=result.message||'Email verified. Please sign in.';}
    }catch(error){out.textContent=error.message;}
  });
  document.querySelector('#otp-back')?.addEventListener('click',()=>{document.querySelector('#otp-panel').hidden=true;if(form)form.hidden=false;});
  document.querySelector('#otp-resend')?.addEventListener('click',async()=>{
    const out=document.querySelector('#otp-status');
    try{const result=(pendingMode==='login'||pendingMode==='unverified')?await request('login/resend',{}):await request('auth/email-verification/resend',{email:pendingEmail});out.textContent=result.message||'Check your inbox and spam folder. Email delivery is not confirmed.';}
    catch(error){const seconds=error.body?.retry_after;out.textContent=seconds?`Wait ${seconds} seconds before requesting another code.`:error.message;}
  });
})();

