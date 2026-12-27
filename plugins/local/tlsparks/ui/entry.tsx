import React,{useEffect} from 'react';
import {Onboarding} from './onboarding';
import {createRoot} from 'react-dom/client';
import {MotionConfig} from 'framer-motion';
import {ReferralCard} from './components/ui/referral-card';
import {SlideToUnlock} from './components/ui/reward-card';
import {ProfileSelector,ProfileIcon} from './components/ui/profile-selector';
import {Plus} from 'lucide-react';
import {Sparkles,UserPlus,BookOpen,Gift} from 'lucide-react';
function Enhanced({host,children}:{host:HTMLElement;children:React.ReactNode}){useEffect(()=>{const fallback=host.nextElementSibling;if(fallback instanceof HTMLElement&&fallback.dataset.sparkFallback===host.dataset.sparksUi)fallback.hidden=true;},[host]);return <MotionConfig reducedMotion="user">{children}</MotionConfig>;}
for(const host of document.querySelectorAll<HTMLElement>('[data-sparks-ui]')){
 let data:any;try{data=JSON.parse(host.dataset.props||'{}');}catch{continue;}
 let element:React.ReactNode=null;
 if(host.dataset.sparksUi==='profiles')element=<ProfileSelector title="Who's learning?" profiles={[...data.profiles,{id:'add',label:'Add account',icon:<ProfileIcon><Plus size={48}/></ProfileIcon>}]} onProfileSelect={(id)=>{const form=document.getElementById('tl-account-action') as HTMLFormElement|null;if(!form)return;(form.elements.namedItem('action') as HTMLInputElement).value=id==='add'?'add':'switch';(form.elements.namedItem('userid') as HTMLInputElement).value=id==='add'?'0':id;form.requestSubmit();}}/>;
 if(host.dataset.sparksUi==='onboarding')element=<Onboarding data={data}/>;
 if(host.dataset.sparksUi==='referral')element=<ReferralCard badgeText="Share your spark" title="Learning is better together." description={`Your friend can earn ${data.amount} Sparks after their first eligible course enrollment. Student referrers also qualify; staff share without receiving rewards.`} imageUrl={data.image} referralLink={data.url} steps={[{icon:<UserPlus/>,text:'Send your invitation.'},{icon:<BookOpen/>,text:'Your friend registers and joins a course.'},{icon:<Sparkles/>,text:'Eligible learners collect Sparks.'}]}/>;
 if(host.dataset.sparksUi==='birthday')element=<div className="spark-gift"><SlideToUnlock shimmer={false} onUnlock={()=>{const form=document.getElementById('spark-birthday-claim');form?.scrollIntoView({block:'center'});}} sliderText="Slide to unwrap your birthday surprise" unlockedContent={<div className="spark-gift-reveal"><Sparkles size={52}/><h2>500 Sparks for you!</h2><p>Collect your gift using the button below.</p></div>}><Gift size={64}/><h2>Happy birthday!</h2><p>A little spark for your next adventure.</p></SlideToUnlock></div>;
 if(host.dataset.sparksUi==='chart'){
  const rows=(data.rows||[]) as {date:string,balance:number}[];const max=Math.max(1,...rows.map(r=>r.balance)),width=600,height=160;
  const points=rows.map((r,i)=>`${20+i*(width-40)/Math.max(1,rows.length-1)},${height-20-r.balance*(height-40)/max}`).join(' ');
  element=<div className="spark-chart"><div className="spark-chart-heading"><Sparkles/><span>Sparks over time</span></div><svg role="img" aria-label="Your Sparks balance over time" viewBox={`0 0 ${width} ${height}`}><path d="M20 140H580" stroke="#b6cbc2"/><polyline points={points} fill="none" stroke="#006653" strokeWidth="3" strokeLinejoin="round"/>{rows.map((r,i)=><circle key={i} cx={20+i*(width-40)/Math.max(1,rows.length-1)} cy={height-20-r.balance*(height-40)/max} r="4" fill="#ce6a21"><title>{r.date}: {r.balance} Sparks</title></circle>)}</svg><p>The transaction table below contains the exact amounts and dates.</p></div>;
 }
 if(element)createRoot(host).render(<Enhanced host={host}>{element}</Enhanced>);
}
