(() => {
  const container = document.getElementById('bsuHymnWrap');
  const player = document.getElementById('bsuHymnPlayer');
  if (!container || !player) return;

  const videoId = player.dataset.videoId;
  const loadPlayer = () => {
    new window.YT.Player(player, {
      videoId,
      playerVars: {
        autoplay: 1,
        mute: 1,
        controls: 0,
        loop: 1,
        playlist: videoId,
        rel: 0,
        iv_load_policy: 3,
        disablekb: 1,
        playsinline: 1,
        origin: window.location.origin,
      },
      events: {
        onReady({ target }) {
          target.getIframe().title = 'BatStateU Hymn and campus video';
          target.mute();
          target.playVideo();
        },
        onStateChange({ data }) {
          if (data === window.YT.PlayerState.PLAYING) {
            container.classList.add('has-video');
          }
        },
        onError() {
          container.classList.remove('has-video');
        },
      },
    });
  };

  if (window.YT?.Player) {
    loadPlayer();
  } else {
    window.onYouTubeIframeAPIReady = loadPlayer;
    const script = document.createElement('script');
    script.src = 'https://www.youtube.com/iframe_api';
    document.head.append(script);
  }
})();
