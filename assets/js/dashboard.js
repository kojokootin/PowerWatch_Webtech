const demoAppliances=[
 {name:'Air conditioner',icon:'❄',watts:920,kwh:8.4,status:'On'},
 {name:'Refrigerator',icon:'▣',watts:115,kwh:5.2,status:'On'},
 {name:'Water heater',icon:'♨',watts:0,kwh:3.8,status:'Off'},
 {name:'Television',icon:'▭',watts:85,kwh:2.1,status:'On'},
 {name:'Electric kettle',icon:'☕',watts:0,kwh:1.4,status:'Off'}
];
function renderAppliances(){
 const target=document.getElementById('applianceList');if(!target)return;
 target.innerHTML=demoAppliances.map(a=>`<div class="appliance-row"><div class="appliance-icon">${a.icon}</div><div><div class="appliance-name">${a.name}</div><div class="appliance-meta">${a.watts.toLocaleString()} W now · ${a.status}</div><div class="bar-track"><div class="bar-fill" style="width:${Math.min(100,a.kwh/9*100)}%"></div></div></div><div class="appliance-usage">${a.kwh.toFixed(1)} <small>kWh</small></div></div>`).join('');
}
function drawUsageChart(){
 const canvas=document.getElementById('usageChart');if(!canvas)return;
 const ctx=canvas.getContext('2d'),rect=canvas.getBoundingClientRect(),dpr=window.devicePixelRatio||1;
 canvas.width=rect.width*dpr;canvas.height=rect.height*dpr;ctx.scale(dpr,dpr);
 const w=rect.width,h=rect.height, dark=document.documentElement.dataset.theme==='dark';
 const muted=dark?'#91a69a':'#89978f',line=dark?'#2c4036':'#e7ede8',green=dark?'#69c5a3':'#1f8068',yellow='#f4bd4f';
 const vals=[4.1,5.2,3.8,6.4,5.1,7.2,5.8],vals2=[3.4,4.3,4.0,4.8,4.4,5.2,4.6],labels=['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
 const pad={l:30,r:12,t:12,b:25},cw=w-pad.l-pad.r,ch=h-pad.t-pad.b;
 ctx.font='10px DM Sans';ctx.textAlign='right';ctx.textBaseline='middle';
 for(let i=0;i<=4;i++){let y=pad.t+ch*i/4;ctx.strokeStyle=line;ctx.beginPath();ctx.moveTo(pad.l,y);ctx.lineTo(w-pad.r,y);ctx.stroke();ctx.fillStyle=muted;ctx.fillText((8-i*2).toString(),pad.l-8,y);}
 labels.forEach((l,i)=>{let x=pad.l+cw*i/6;ctx.fillStyle=muted;ctx.textAlign='center';ctx.fillText(l,x,h-8);});
 const plot=(arr,color)=>{ctx.beginPath();arr.forEach((v,i)=>{let x=pad.l+cw*i/6,y=pad.t+ch*(1-v/8);i?ctx.lineTo(x,y):ctx.moveTo(x,y)});ctx.strokeStyle=color;ctx.lineWidth=2.5;ctx.lineJoin='round';ctx.lineCap='round';ctx.stroke();arr.forEach((v,i)=>{let x=pad.l+cw*i/6,y=pad.t+ch*(1-v/8);ctx.beginPath();ctx.arc(x,y,3,0,Math.PI*2);ctx.fillStyle=color;ctx.fill();});};
 plot(vals2,yellow);plot(vals,green);
}
document.addEventListener('DOMContentLoaded',()=>{renderAppliances();drawUsageChart();window.addEventListener('resize',drawUsageChart);});
