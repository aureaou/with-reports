let map
let itemMarkers=[]
let facultyMarkers=[]
let localUserId=null

// Check authentication on page load
window.addEventListener('load',async()=>{
  const userId=localStorage.getItem('dorsu_user_id')
  
  // If not logged in, redirect to login
  if(!userId || !userId.startsWith('user_')){
    window.location.href='login.html'
    return
  }
  
  // Extract just the numeric ID from the user_ID format
  localUserId=userId.replace('user_','')
  
  // User is logged in, initialize the app
  // Bind navigation early so clicks work even if data loading fails
  bindNav()
  bindActions()
  initMap()
  try { await loadFaculties() } catch(e) {}
  bindFilters()
  bindForm()
  setupEditModal()
  try { await loadItems(); await loadRecentItems() } catch(e) {}
  setupProfileButton()
})

function initMap(){
  map=L.map('map').setView([6.9302,126.2411],16)
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{
    attribution:'&copy; OpenStreetMap contributors'
  }).addTo(map)
}

async function fetchJSON(url){
  // Support URLs with query string. Route must be passed as a separate GET param
  // e.g. fetchJSON('api/items?reporter_id=1') -> index.php?route=/api/items&reporter_id=1
  const parts = url.split('?')
  let route = parts[0] || ''
  const query = parts[1] || ''
  if (!route.startsWith('/')) route = '/' + route
  const qs = query ? '&' + query : ''
  const r = await fetch('index.php?route=' + encodeURIComponent(route) + qs)
  return r.json()
}

function clearMarkers(arr){arr.forEach(m=>map.removeLayer(m));arr.length=0}

function renderList(items){const list=document.getElementById('list');list.innerHTML='';items.forEach(it=>{const d=document.createElement('div');d.className='item';d.innerHTML=`<strong>${it.title}</strong> ${it.category} ${it.status}`;list.appendChild(d)})}

async function loadFaculties(){
  const faculties=await fetchJSON('api/faculties')
  const sel=document.getElementById('faculty');sel.innerHTML='<option value="">All Faculties</option>'
  const sel2=document.getElementById('facultySelect');sel2.innerHTML=''
  faculties.forEach(f=>{
    const o=document.createElement('option');o.value=f.id;o.text=f.name;sel.appendChild(o)
    const o2=document.createElement('option');o2.value=f.id;o2.text=f.name;sel2.appendChild(o2)
    // coordinates removed: do not place faculty markers on the map
  })
}

async function loadItems(){
  const params=new URLSearchParams()
  const q=document.getElementById('q').value.trim();if(q)params.set('q',q)
  const cat=document.getElementById('category').value.trim();if(cat)params.set('category',cat)
  const fac=document.getElementById('faculty').value; if(fac)params.set('faculty_id',fac)
  const status=document.getElementById('status').value; if(status)params.set('status',status)
  const items=await fetchJSON('api/items?'+params.toString())
  renderList(items)
  // coordinates removed: no markers created for items
}

function bindFilters(){document.getElementById('applyFilters').addEventListener('click',loadItems)}

function bindForm(){
  const form=document.getElementById('reportForm')
  const drop=document.getElementById('photoDrop')
  const input=document.getElementById('photoInput')
  const preview=document.getElementById('photoPreview')

  function renderPreviews(files){
    preview.innerHTML=''
    Array.from(files).forEach(f=>{
      const url=URL.createObjectURL(f)
      const img=document.createElement('img');img.src=url
      preview.appendChild(img)
    })
  }
  function setFiles(files){
    const dt=new DataTransfer()
    Array.from(files).slice(0,5).forEach(f=>dt.items.add(f))
    input.files=dt.files
    renderPreviews(input.files)
  }
  drop.addEventListener('click',()=>input.click())
  input.addEventListener('change',()=>{
    setFiles(input.files)
  })
  drop.addEventListener('dragover',e=>{e.preventDefault();drop.classList.add('drag')})
  drop.addEventListener('dragleave',()=>drop.classList.remove('drag'))
  drop.addEventListener('drop',e=>{
    e.preventDefault();drop.classList.remove('drag')
    const files=e.dataTransfer.files
    setFiles(files)
  })

  form.addEventListener('submit',async e=>{
    e.preventDefault()
    
    if(!localUserId){
      alert('❌ Error: User ID not found. Please refresh the page and login again.');
      return;
    }
    
    // Basic front-end validation for photos
    const files=input.files
    if(files.length>5){alert('Upload up to 5 photos only');return}
    for(const f of files){
      const okType=(f.type==='image/png'||f.type==='image/jpeg')
      if(!okType){alert('Only PNG or JPG allowed');return}
      if(f.size>10*1024*1024){alert('Each file must be ≤10MB');return}
    }
    const fd=new FormData(form)
    // Append selected files
    for(const f of files){fd.append('photos[]',f)}
    // Append reporter_id - ensure it's properly set
    fd.append('reporter_id',localUserId)
    
    console.log('Submitting report with reporter_id:', localUserId);
    
    try {
      const r=await fetch('index.php?route=/api/items',{method:'POST',body:fd})
      const j=await r.json()
      
      console.log('Server response:', r.status, j);
      
      if(r.ok){
        alert('✓ Report submitted successfully! Redirecting to My Reports...')
        form.reset();preview.innerHTML=''
        // Switch to My Reports view
        setTimeout(()=>{
          const btnMy=document.getElementById('navMy')
          const btnLost=document.getElementById('navLost')
          const btnFound=document.getElementById('navFound')
          const btnReport=document.getElementById('navReport')
          const lost=document.getElementById('lostView')
          const found=document.getElementById('foundView')
          const report=document.getElementById('reportView')
          const my=document.getElementById('myView')
          btnMy.classList.add('active');btnLost.classList.remove('active');btnFound.classList.remove('active');btnReport.classList.remove('active')
          lost.classList.add('hidden');found.classList.add('hidden');report.classList.add('hidden');my.classList.remove('hidden')
          loadMyItems();loadItems();loadRecentItems()
        }, 500)
      } else {
        alert('❌ Error: ' + (j.error || 'Failed to submit report'))
      }
    } catch(err) {
      console.error('Submit error:', err)
      alert('❌ Network error: ' + err.message)
    }
  })
}

function bindNav(){
  const lost=document.getElementById('lostView')
  const report=document.getElementById('reportView')
  const found=document.getElementById('foundView')
  const my=document.getElementById('myView')
  const btnLost=document.getElementById('navLost')
  const btnFound=document.getElementById('navFound')
  const btnReport=document.getElementById('navReport')
  const btnMy=document.getElementById('navMy')
  btnLost.addEventListener('click',()=>{btnLost.classList.add('active');btnReport.classList.remove('active');
    btnFound.classList.remove('active');btnMy.classList.remove('active');
    lost.classList.remove('hidden');found.classList.add('hidden');report.classList.add('hidden');my.classList.add('hidden')})
  btnFound.addEventListener('click',()=>{btnFound.classList.add('active');btnLost.classList.remove('active');
    btnReport.classList.remove('active');btnMy.classList.remove('active');
    lost.classList.add('hidden');found.classList.remove('hidden');report.classList.add('hidden');my.classList.add('hidden');loadFoundItems()})
  btnReport.addEventListener('click',()=>{btnReport.classList.add('active');btnLost.classList.remove('active');
    btnFound.classList.remove('active');btnMy.classList.remove('active');
    lost.classList.add('hidden');found.classList.add('hidden');report.classList.remove('hidden');my.classList.add('hidden')})
  btnMy.addEventListener('click',()=>{btnMy.classList.add('active');btnLost.classList.remove('active');
    btnFound.classList.remove('active');btnReport.classList.remove('active');
    lost.classList.add('hidden');found.classList.add('hidden');report.classList.add('hidden');my.classList.remove('hidden');loadMyItems()})
}

function bindActions(){
  const rf=document.getElementById('refreshFound'); if(rf) rf.addEventListener('click',loadFoundItems)
  const rm=document.getElementById('refreshMy'); if(rm) rm.addEventListener('click',loadMyItems)
}

async function loadRecentItems(){
  const items=await fetchJSON('api/items')
  const grid=document.getElementById('recentGrid');grid.innerHTML=''
  items.slice(0,8).forEach(it=>{grid.appendChild(card(it))})
}

async function loadFoundItems(){
  const items=await fetchJSON('api/items?status=found')
  const grid=document.getElementById('foundGrid');grid.innerHTML=''
  items.forEach(it=>{grid.appendChild(card(it))})
}

async function loadMyItems(){
  if(!localUserId){
    console.error('User ID not available');
    return;
  }
  console.log('Loading my items for user ID:', localUserId);
  const items=await fetchJSON('api/items?reporter_id='+encodeURIComponent(localUserId))
  console.log('Items returned:', items);
  const grid=document.getElementById('myGrid');grid.innerHTML=''
  items.forEach(it=>{grid.appendChild(myCard(it))})
  updateStats(items);
}

function updateStats(items){
  const total = items.length;
  const pending = items.filter(it => it.status === 'pending').length;
  const approved = items.filter(it => it.status === 'verified' || it.status === 'found').length;
  const declined = items.filter(it => it.status === 'claimed').length;
  document.getElementById('statTotal').textContent = total;
  document.getElementById('statPending').textContent = pending;
  document.getElementById('statApproved').textContent = approved;
  document.getElementById('statDeclined').textContent = declined;
}

function card(it){
  const d=document.createElement('div');d.className='card'
  if(it.cover_url){const img=document.createElement('img');img.src=it.cover_url;d.appendChild(img)}
  const body=document.createElement('div');body.className='card-body'
  const h=document.createElement('div');h.innerHTML=`<strong>${it.title}</strong> <span class="badge ${it.status}">${it.status}</span>`
  const p=document.createElement('div');p.textContent=it.category
  body.appendChild(h);body.appendChild(p);d.appendChild(body)
  return d
}
function myCard(it){
  const d=card(it)
  const body=d.querySelector('.card-body')
  const actions=document.createElement('div')
  actions.style.display='flex'
  actions.style.gap='8px'
  actions.style.marginTop='8px'
  
  const del=document.createElement('button');del.textContent='Delete';del.className='btn-secondary';
  del.addEventListener('click',async()=>{
    if(!confirm('Delete this report?')) return
    const r=await fetch('index.php?route=/api/items/'+it.id+'?reporter_id='+encodeURIComponent(localUserId),{method:'DELETE'})
    if(r.ok){
      alert('Report deleted successfully');
      loadMyItems();loadItems();loadRecentItems()
    }else{
      alert('Failed to delete report');
    }
  })
  
  const edit=document.createElement('button');edit.textContent='Edit';edit.className='btn-primary';
  edit.style.flex='1'
  del.style.flex='1'
  edit.addEventListener('click',()=>{
    openEditModal(it);
  })
  
  actions.appendChild(del);body.appendChild(actions)
  actions.appendChild(edit);
  return d
}

function setupProfileButton(){
  const btn=document.getElementById('profileBtn')
  const menu=document.getElementById('profileMenu')
  const logoutBtn=document.getElementById('logoutBtn')
  
  if(btn && menu){
    btn.addEventListener('click',(e)=>{
      e.stopPropagation()
      menu.classList.toggle('hidden')
    })
    
    logoutBtn.addEventListener('click',()=>{
      localStorage.removeItem('dorsu_user_id')
      window.location.href='login.html'
    })
    
    // Close menu when clicking outside
    document.addEventListener('click',(e)=>{
      if(!btn.contains(e.target) && !menu.contains(e.target)){
        menu.classList.add('hidden')
      }
    })
  }
}

function openEditModal(item){
  const modal = document.getElementById('editModal');
  document.getElementById('editItemId').value = item.id;
  document.getElementById('editTitle').value = item.title;
  document.getElementById('editCategory').value = item.category;
  document.getElementById('editDescription').value = item.description || '';
  document.getElementById('editLocation').value = item.location || '';
  document.getElementById('editLocationDetails').value = item.location_details || '';
  if(item.last_seen_at) document.getElementById('editLastSeen').value = item.last_seen_at;
  modal.classList.remove('hidden');
}

function closeEditModalUI(){
  const modal = document.getElementById('editModal');
  modal.classList.add('hidden');
}

function setupEditModal(){
  const closeBtn = document.getElementById('closeEditModal');
  const form = document.getElementById('editForm');
  const modal = document.getElementById('editModal');
  
  if(closeBtn){
    closeBtn.addEventListener('click', closeEditModalUI);
  }
  
  // Close on background click
  if(modal){
    modal.addEventListener('click', (e)=>{
      if(e.target === modal){
        closeEditModalUI();
      }
    });
  }
  
  if(form){
    form.addEventListener('submit', async (e)=>{
      e.preventDefault();
      const itemId = document.getElementById('editItemId').value;
      const title = document.getElementById('editTitle').value;
      const category = document.getElementById('editCategory').value;
      const description = document.getElementById('editDescription').value;
      const location = document.getElementById('editLocation').value;
      const location_details = document.getElementById('editLocationDetails').value;
      const last_seen_at = document.getElementById('editLastSeen').value;
      
      const fd = new FormData();
      fd.append('title', title);
      fd.append('category', category);
      fd.append('description', description);
      fd.append('location', location);
      fd.append('location_details', location_details);
      fd.append('last_seen_at', last_seen_at);
      fd.append('reporter_id', localUserId);
      
      try{
        const r = await fetch('index.php?route=/api/items/'+itemId, {method: 'PUT', body: fd});
        const j = await r.json();
        
        if(r.ok){
          alert('✓ Report updated successfully!');
          closeEditModalUI();
          loadMyItems();loadItems();loadRecentItems();
        }else{
          alert('❌ Error: ' + (j.error || 'Failed to update report'));
        }
      }catch(err){
        console.error('Update error:', err);
        alert('❌ Network error: ' + err.message);
      }
    });
  }
}
