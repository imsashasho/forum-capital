function extractYouTubeId(input) {
  if (!input) return null;

  if (/^[a-zA-Z0-9_-]{11}$/.test(input.trim())) {
    return input.trim();
  }

  try {
    const url = new URL(input);

    if (url.hostname.includes("youtube.com") && url.searchParams.has("v")) {
      return url.searchParams.get("v");
    }

    if (url.hostname === "youtu.be") {
      return url.pathname.slice(1).split("?")[0];
    }

    const match = url.pathname.match(/\/(embed|v)\/([a-zA-Z0-9_-]{11})/);
    if (match) return match[2];
  } catch {}

  return null;
}

export default class MusicPlayerCore {
  /**
   * @param {HTMLElement} container — element where we insert the player
   * @param {string} youtubeInput — link to youtube video
   * @param {number} [initialVolume=15] — initial volume 0-100
   **/

  constructor(youtubeInput, initialVolume = 15, autoplay = true) {
    this.videoId = extractYouTubeId(youtubeInput);
    this.volume = initialVolume;
    this.player = null;
    this.ready = false;
    this.playing = autoplay;
    this.autoplay = autoplay;

    if (!this.videoId) {
      console.error("MusicPlayerCore: failed to recognize YouTube ID from:", youtubeInput);
    }
  }

  _loadYouTubeAPI() {
    return new Promise((resolve) => {
      if (window.YT?.Player) {
        resolve();
        return;
      }

      if (!document.getElementById("yt-iframe-api")) {
        const tag = document.createElement("script");
        tag.id = "yt-iframe-api";
        tag.src = "https://www.youtube.com/iframe_api";
        document.head.appendChild(tag);
      }

      const prev = window.onYouTubeIframeAPIReady;

      window.onYouTubeIframeAPIReady = () => {
        prev?.();
        resolve();
      };
    });
  }

  _createHiddenPlayer() {
    const ytDiv = document.createElement("div");
    ytDiv.style.display = "none";
    document.body.appendChild(ytDiv);
    this._ytDiv = ytDiv;

    this.player = new window.YT.Player(ytDiv, {
      videoId: this.videoId,
      playerVars: { autoplay: 1, loop: 1, playlist: this.videoId },
      events: {
        onReady: () => {
          this.ready = true;
          this.player.setVolume(this.volume);
          if (this.autoplay) {
            this.player.playVideo();
            this.onReady?.();
          } else {
            this.player.pauseVideo();
            this.onReady?.();
          }
        },
        onStateChange: (e) => {
          if (e.data === window.YT.PlayerState.ENDED) {
            this.player.seekTo(0);
            this.player.playVideo();
          }
        },
      },
    });
  }

  mute() {
    this.player?.mute();
  }

  unmute() {
    this.player?.unMute();
    this.player?.setVolume(this.volume);
  }

  async init() {
    await this._loadYouTubeAPI();
    this._createHiddenPlayer();

    // if (!this.autoplay) {
    //   const resume = () => {
    //     if (this.ready) {
    //       this.player?.playVideo();
    //       document.removeEventListener("touchstart", resume);
    //       document.removeEventListener("click", resume);
    //     }
    //   };
    //   document.addEventListener("touchstart", resume, { once: true });
    //   document.addEventListener("click", resume, { once: true });
    // }
  }

  destroy() {
    this.player?.stopVideo();
    this.player?.destroy();
    this.player = null;

    this._ytDiv?.remove();
    this._ytDiv = null;

    this.ready = false;
    this.playing = false;
  }
}
