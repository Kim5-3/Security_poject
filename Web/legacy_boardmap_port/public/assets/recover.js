(() => {
  const form=document.querySelector('#recovery-form'), status=document.querySelector('#recovery-status'), questions=document.querySelector('#recovery-questions');
  let csrf='', captcha=null, challengeId=0, answers=[];
  const request=async(path,data)=>{if(!csrf)csrf=(await(await fetch('/api/csrf')).json()).csrf_token;const r=await fetch(`/api/${path}`,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify({...data,csrf_token:csrf})});const b=r.status===204?{}:await r.json();if(!r.ok)throw new Error(b.detail||'Request failed.');return b;};
  async function loadCaptcha(){const r=await fetch('/api/captcha');captcha=await r.json();document.querySelector('#recovery-captcha').src=captcha.image;form.elements.captcha_answer.value='';}
  document.querySelector('#recovery-refresh').addEventListener('click',loadCaptcha);loadCaptcha();
  form.addEventListener('submit',async e=>{
    e.preventDefault();status.textContent='';const email=form.elements.email.value.trim().toLowerCase();
    try{
      if(!challengeId){const result=await request('password/questions',{email,captcha_token:captcha.token,captcha_answer:form.elements.captcha_answer.value});challengeId=result.challenge_id;answers=result.questions;questions.replaceChildren();for(let i=0;i<answers.length;i++){const label=document.createElement('label');label.textContent=answers[i].question;const input=document.createElement('input');input.name=`answer_${i}`;input.required=true;input.autocomplete='off';label.append(input);questions.append(label);}form.elements.captcha_answer.closest('#captcha-box').hidden=true;status.textContent='Answer both selected questions, then submit again.';return;}
      if(answers.length){const entries=answers.map((q,i)=>({question_key:q.question_key,answer:form.elements[`answer_${i}`].value}));await request('password/verify-questions',{email,challenge_id:challengeId,answers:entries});answers=[];questions.replaceChildren();form.elements.otp.required=true;form.elements.new_password.required=true;status.textContent='A reset code was sent to the account email. Enter it with your new password, then submit again.';return;}
      await request('password/reset',{email,otp:form.elements.otp.value,new_password:form.elements.new_password.value});status.textContent='Password changed. Redirecting to sign in.';setTimeout(()=>location.href='/login',1200);
    }catch(err){status.textContent=err.message;if(!challengeId)loadCaptcha();}
  });
})();
