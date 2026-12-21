/* Pilih titik: peta OpenStreetMap (gratis), arah dibuka di Google Maps */
function initPeta(){
  document.querySelectorAll('.petabox').forEach(box=>{
    if(box.dataset.on) return; box.dataset.on=1;
    const lat=box.querySelector('[name=lat]'), lng=box.querySelector('[name=lng]'), info=box.querySelector('.petainfo'), el=box.querySelector('.peta');
    let map, pin;
    function set(a,o,geser){
      lat.value=a.toFixed(6); lng.value=o.toFixed(6);
      info.innerHTML='✅ Titik dipilih · <a target="_blank" rel="noopener" href="https://www.google.com/maps?q='+lat.value+','+lng.value+'">cek di Google Maps</a>';
      if(!map) return;
      if(!pin){ pin=L.marker([a,o],{draggable:true}).addTo(map); pin.on('dragend',()=>{const p=pin.getLatLng();set(p.lat,p.lng)}); } else pin.setLatLng([a,o]);
      if(geser) map.setView([a,o],17);
    }
    if(window.L){
      map=L.map(el).setView([-3.985,122.515],12);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap'}).addTo(map);
      map.on('click',e=>set(e.latlng.lat,e.latlng.lng));
    } else el.textContent='Peta tidak termuat. Pakai tombol Lokasi saya.';
    if(lat.value && lng.value) set(+lat.value,+lng.value,true);
    box.querySelector('.gps').onclick=()=>{
      if(!navigator.geolocation){info.textContent='HP ini tidak mendukung lokasi. Ketuk peta.';return}
      info.textContent='Mencari lokasi…';
      navigator.geolocation.getCurrentPosition(p=>set(p.coords.latitude,p.coords.longitude,true),
        ()=>{info.textContent='Lokasi tidak bisa dibaca. Izinkan akses lokasi, atau ketuk peta.'},{enableHighAccuracy:true,timeout:15000});
    };
    const form=box.closest('form');
    if(box.dataset.wajib && form) form.addEventListener('submit',e=>{ if(!lat.value){e.preventDefault();e.stopImmediatePropagation();info.textContent='⚠️ Pilih titik lokasi dulu.';box.scrollIntoView({block:'center'})} },true);
  });
}
