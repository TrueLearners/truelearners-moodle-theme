import React,{useEffect} from 'react';
import {createRoot} from 'react-dom/client';
import {MotionConfig} from 'framer-motion';
import HowItWorks from './components/ui/how-it-works';
function Registration({host,data}:{host:HTMLElement,data:any}) {
  useEffect(()=>{
    host.dataset.registrationReady='true';
    const fallback=host.nextElementSibling;
    if(fallback instanceof HTMLElement&&fallback.dataset.sparkFallback==='registration')fallback.hidden=true;
  },[host]);
  return <MotionConfig reducedMotion="user"><HowItWorks features={data.features}/></MotionConfig>;
}
function mountRegistration(){
  for(const host of document.querySelectorAll<HTMLElement>('[data-sparks-ui=registration]')){
    if(host.dataset.registrationMounted)continue;
    try{
      const data=JSON.parse(host.dataset.props||'{}');
      host.dataset.registrationMounted='true';
      createRoot(host).render(<Registration host={host} data={data}/>);
    }catch(error){console.error('TrueLearners registration could not load',error);}
  }
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',mountRegistration,{once:true});
else mountRegistration();
