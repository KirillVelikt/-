(() => {
 const toggle=document.querySelector('.menu-toggle');
 if(toggle){toggle.addEventListener('click',()=>{let nav=document.querySelector('.topnav');if(!nav)return;nav.classList.toggle('mobile-open');});}
 if('serviceWorker' in navigator && location.protocol==='https:'){window.addEventListener('load',()=>navigator.serviceWorker.register('sw.js').catch(()=>{}));}
})();
