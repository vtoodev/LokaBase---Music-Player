class MusicPlayer{
  constructor(){
    this.audio=document.getElementById('audioPlayer');
    this.playlist=[];this.currentTrackIndex=0;this.isPlaying=false;
    this.isShuffled=false;this.isRepeating=false;this.searchTimeout=null;
    this.currentCategory='all';
    this.memory={
      currentTrack:null,currentTime:0,volume:0.7,
      category:'all',searchQuery:'',isPlaying:false,
      isShuffled:false,isRepeating:false
    };
    this.counted=false;this.lastUrl='';this.init();
  }

  init(){
    this.cacheElements();
    this.setupListeners();
    this.loadMemory();
    this.loadCategories();
    this.loadPopularTracks();
  }

  cacheElements(){
    this.el={
      playBtn:document.getElementById('playBtn'),
      prevBtn:document.getElementById('prevBtn'),
      nextBtn:document.getElementById('nextBtn'),
      shuffleBtn:document.getElementById('shuffleBtn'),
      repeatBtn:document.getElementById('repeatBtn'),
      progressBar:document.getElementById('progressBar'),
      progress:document.getElementById('progress'),
      currentTime:document.getElementById('currentTime'),
      totalTime:document.getElementById('totalTime'),
      volumeSlider:document.getElementById('volumeSlider'),
      volumeLevel:document.getElementById('volumeLevel'),
      trackTitle:document.getElementById('trackTitle'),
      trackArtist:document.getElementById('trackArtist'),
      trackCategory:document.getElementById('trackCategory'),
      albumArt:document.getElementById('albumArt'),
      albumImage:document.getElementById('albumImage'),
      playlist:document.getElementById('playlist'),
      searchInput:document.getElementById('searchInput'),
      categoryFilter:document.getElementById('categoryFilter'),
      aboutBtn:document.getElementById('aboutBtn')
    };
  }

  setupListeners(){
    this.el.playBtn.addEventListener('click',()=>this.togglePlay());
    this.el.prevBtn.addEventListener('click',()=>this.playPrevious());
    this.el.nextBtn.addEventListener('click',()=>this.playNext());
    this.el.shuffleBtn.addEventListener('click',()=>this.toggleShuffle());
    this.el.repeatBtn.addEventListener('click',()=>this.toggleRepeat());
    this.el.progressBar.addEventListener('click',e=>this.seekTo(e));
    this.audio.addEventListener('timeupdate',()=>this.updateProgress());
    this.audio.addEventListener('loadedmetadata',()=>this.updateDuration());
    this.audio.addEventListener('ended',()=>this.handleTrackEnd());
    this.audio.addEventListener('canplay',()=>{if(this.isPlaying)this.play().catch(()=>{});});

    /* drag volume */
    this.dragVol=false;
    this.el.volumeSlider.addEventListener('mousedown',e=>{this.dragVol=true;this.setVolume(e);});
    document.addEventListener('mousemove',e=>{if(this.dragVol)this.setVolume(e);});
    document.addEventListener('mouseup',()=>this.dragVol=false);
    this.el.volumeSlider.addEventListener('touchstart',e=>{this.dragVol=true;this.setVolume(e.touches[0]);});
    document.addEventListener('touchmove',e=>{if(this.dragVol)this.setVolume(e.touches[0]);});
    document.addEventListener('touchend',()=>this.dragVol=false);

    this.el.searchInput.addEventListener('input',e=>this.handleSearch(e));
    this.el.categoryFilter.addEventListener('change',e=>this.handleCategoryChange(e));
    this.el.aboutBtn.addEventListener('click',()=>new bootstrap.Modal(document.getElementById('aboutModal')).show());
    window.addEventListener('beforeunload',()=>this.saveMemory());
    document.addEventListener('keydown',e=>this.handleKeyboard(e));
  }

  loadMemory(){
    try{
      const s=localStorage.getItem('LokaBase_memory');
      if(s) this.memory=JSON.parse(s);
      this.currentCategory=this.memory.category||'all';
      this.el.searchInput.value=this.memory.searchQuery||'';
      this.audio.volume=this.memory.volume||0.7;
      this.el.volumeLevel.style.width=(this.audio.volume*100)+'%';
      this.isShuffled=this.memory.isShuffled||false;
      this.isRepeating=this.memory.isRepeating||false;
      if(this.isShuffled) this.el.shuffleBtn.style.color='var(--primary)';
      if(this.isRepeating){this.el.repeatBtn.style.color='var(--primary)';this.audio.loop=true;}
    }catch{}
  }

  saveMemory(){
    try{
      this.memory.currentTrack=this.playlist[this.currentTrackIndex]||null;
      this.memory.currentTime=this.audio.currentTime;
      this.memory.volume=this.audio.volume;
      this.memory.category=this.currentCategory;
      this.memory.searchQuery=this.el.searchInput.value;
      this.memory.isPlaying=this.isPlaying;
      this.memory.isShuffled=this.isShuffled;
      this.memory.isRepeating=this.isRepeating;
      localStorage.setItem('LokaBase_memory',JSON.stringify(this.memory));
    }catch{}
  }

  async loadCategories(){
    try{
      const res=await fetch('api.php?action=getCategories');
      const cats=await res.json();
      const filter=this.el.categoryFilter;
      filter.innerHTML='<option value="all">All Categories</option>';
      const hitsOpt=document.createElement('option');
      hitsOpt.value='HITS';hitsOpt.textContent='🔥 HITS (≥50)';
      filter.appendChild(hitsOpt);
      cats.forEach(c=>{
        const o=document.createElement('option');o.value=c.name;o.textContent=c.name;filter.appendChild(o);
      });
      if(this.memory.category&&this.memory.category!=='all') filter.value=this.memory.category;
    }catch{}
  }

  async loadPopularTracks(){
    try{
      const res=await fetch(`api.php?action=getPopularTracks&category=${this.currentCategory}`);
      let tracks=await res.json();
      if(this.currentCategory==='HITS') tracks=tracks.filter(t=>t.play_count>=50);
      this.playlist=tracks;this.renderPlaylist();
      if(this.memory.currentTrack){
        const idx=tracks.findIndex(t=>t.id===this.memory.currentTrack.id);
        if(idx!==-1){this.currentTrackIndex=idx;this.loadTrack(idx,false);this.audio.currentTime=this.memory.currentTime||0;}
      }else if(tracks.length>0){this.loadTrack(0,false);}
    }catch{}
  }

  async searchTracks(query){
    if(!query.trim()) return this.loadPopularTracks();
    try{
      const res=await fetch(`api.php?action=searchTracks&query=${encodeURIComponent(query)}&category=${this.currentCategory}`);
      const tracks=await res.json();this.playlist=tracks;this.renderPlaylist();if(tracks.length>0) this.loadTrack(0,false);
    }catch{}
  }

  handleSearch(e){
    clearTimeout(this.searchTimeout);
    const q=e.target.value;
    this.searchTimeout=setTimeout(()=>this.searchTracks(q),300);
  }
  handleCategoryChange(e){
    this.currentCategory=e.target.value;
    this.loadPopularTracks();
  }

  async loadTrack(index,autoplay=false){
    if(index<0||index>=this.playlist.length) return;
    const t=this.playlist[index];
    if(this.audio.src===t.url){if(autoplay&&!this.isPlaying)this.play();return;}
    this.currentTrackIndex=index;this.counted=false;
    this.el.albumArt.style.opacity='0';
    await new Promise(r=>setTimeout(r,200));
    this.audio.src=t.url;
    this.el.trackTitle.textContent=t.name;
    this.el.trackArtist.textContent=t.artist;
    this.el.trackCategory.textContent=t.category_name||'';
    this.el.albumImage.src=t.album_art||'https://picsum.photos/seed/default/200/200.jpg';
    this.updatePlaylistUI();this.saveMemory();
    this.el.albumArt.style.opacity='1';
    if(autoplay){this.isPlaying=true;this.audio.play().catch(()=>this.isPlaying=false);}
  }

  togglePlay(){
    if(this.audio.src===''||this.audio.src==='about:blank'){if(this.playlist.length>0)this.loadTrack(this.currentTrackIndex,true);return;}
    this.isPlaying?this.pause():this.play();
  }
  async play(){
    try{
      await this.audio.play();this.isPlaying=true;
      this.el.playBtn.innerHTML='<i class="bi bi-pause-fill"></i>';
      this.el.albumArt.classList.add('playing');this.saveMemory();
    }catch{this.isPlaying=false;this.el.playBtn.innerHTML='<i class="bi bi-play-fill"></i>';}
  }
  pause(){
    this.audio.pause();this.isPlaying=false;
    this.el.playBtn.innerHTML='<i class="bi bi-play-fill"></i>';
    this.el.albumArt.classList.remove('playing');this.saveMemory();
  }
  playPrevious(){
    let idx=this.currentTrackIndex-1;if(idx<0) idx=this.playlist.length-1;
    this.loadTrack(idx,true);
  }
  playNext(){
    let idx;if(this.isShuffled){idx=Math.floor(Math.random()*this.playlist.length);}
    else{idx=this.currentTrackIndex+1;if(idx>=this.playlist.length) idx=0;}
    this.loadTrack(idx,true);
  }
  toggleShuffle(){
    this.isShuffled=!this.isShuffled;
    this.el.shuffleBtn.style.color=this.isShuffled?'var(--primary)':'var(--white)';
    this.saveMemory();
  }
  toggleRepeat(){
    this.isRepeating=!this.isRepeating;
    this.el.repeatBtn.style.color=this.isRepeating?'var(--primary)':'var(--white)';
    this.audio.loop=this.isRepeating;this.saveMemory();
  }
  seekTo(e){
    const r=this.el.progressBar.getBoundingClientRect();
    const pct=(e.clientX-r.left)/r.width;
    this.audio.currentTime=pct*this.audio.duration;
    this.saveMemory();
  }
  updateProgress(){
    if(isNaN(this.audio.duration)||!this.audio.currentTime)return;
    const pct=(this.audio.currentTime/this.audio.duration)*100;
    this.el.progress.style.width=pct+'%';
    this.el.currentTime.textContent=this.formatTime(this.audio.currentTime);
    if(!this.counted&&this.audio.currentTime>=this.audio.duration/2){this.counted=true;this.recordPlay();}
  }
  updateDuration(){
    if(!isNaN(this.audio.duration))this.el.totalTime.textContent=this.formatTime(this.audio.duration);
  }
  setVolume(e){
    const r=this.el.volumeSlider.getBoundingClientRect();
    const clientX=e.clientX||e.pageX;
    const pct=Math.max(0,Math.min(1,(clientX-r.left)/r.width));
    this.audio.volume=pct;
    this.el.volumeLevel.style.width=(pct*100)+'%';
    this.saveMemory();
  }
  handleTrackEnd(){
    if(this.isRepeating){this.audio.currentTime=0;this.play();}else this.playNext();
  }
  formatTime(sec){
    if(isNaN(sec))return'0:00';
    const m=Math.floor(sec/60);
    const s=Math.floor(sec%60);
    return`${m}:${s.toString().padStart(2,'0')}`;
  }
  formatPlayCount(cnt){
    if(cnt>=1000000000)return(cnt/1000000000).toFixed(1)+'mlyr';
    if(cnt>=1000000)return(cnt/1000000).toFixed(1)+'jt';
    if(cnt>=1000)return(cnt/1000).toFixed(1)+'rb';
    return cnt.toString();
  }
  renderPlaylist(){
    this.el.playlist.innerHTML='';
    if(this.playlist.length===0){
      this.el.playlist.innerHTML='<div class="text-center text-muted">No tracks found</div>';
      return;
    }
    this.playlist.forEach((t,i)=>{
      const div=document.createElement('div');
      div.className='track-item';
      div.innerHTML=`
        <div class="track-number">${i+1}</div>
        <div class="track-details">
          <div class="track-name">${t.name}</div>
          <div class="track-artist">${t.artist}</div>
          <div class="track-category">${t.category_name||''}</div>
        </div>
        <div class="track-stats">
          ${t.play_count>0?`<span class="play-count">▶ ${this.formatPlayCount(t.play_count)}</span>`:''}
          ${t.is_global_hits?'<span class="global-hits-badge">🔥 HITS</span>':''}
        </div>
      `;
      div.addEventListener('click',()=>this.loadTrack(i,true));
      this.el.playlist.appendChild(div);
    });
    this.updatePlaylistUI();
  }
  updatePlaylistUI(){
    const items=this.el.playlist.querySelectorAll('.track-item');
    items.forEach((item,idx)=>item.classList.toggle('active',idx===this.currentTrackIndex));
  }
  handleKeyboard(e){
    if(['Space','ArrowLeft','ArrowRight'].includes(e.code))e.preventDefault();
    if(e.code==='Space')this.togglePlay();
    if(e.code==='ArrowLeft')this.playPrevious();
    if(e.code==='ArrowRight')this.playNext();
  }
  async recordPlay(){
    const t=this.playlist[this.currentTrackIndex];
    if(!t)return;
    try{
      await fetch('api.php?action=recordPlay',{
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({track_id:t.id,duration:this.audio.duration,current_time:this.audio.currentTime})
      });
      t.play_count++;
      this.renderPlaylist();
    }catch{}
  }
}

document.addEventListener('DOMContentLoaded',()=>new MusicPlayer());

/* ANTI INSPECT – FINAL LOCK */
(function(){
  document.oncontextmenu=e=>e.preventDefault();
  document.onkeydown=e=>{
    if(e.key==='F12'||((e.ctrlKey||e.metaKey)&&e.shiftKey&&(e.key==='I'||e.key==='C'||e.key==='J'))||((e.ctrlKey||e.metaKey)&&e.key==='U')){e.preventDefault();return false;}
  };
  setInterval(()=>{console.clear();console.log('%cSTOP – LokaBase Protected','color:red;font-size:30px;font-weight:bold');},500);
  document.addEventListener('DOMContentLoaded',()=>document.body.oncontextmenu=e=>e.preventDefault());
})();