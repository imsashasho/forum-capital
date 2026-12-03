import MusicPlayerCore from "./MusicPlayerCore";

export default class MusicPlayer extends MusicPlayerCore {
  constructor(container, youtubeInput, i18n, initialVolume = 15, autoplay = true) {
    super(youtubeInput, initialVolume, autoplay);
    this.container = container;
    this.i18n = i18n;
    this._barEl = null;
  }

  _renderBar() {
    const bar = document.createElement("div");
    bar.className = "mp-bar";

    bar.innerHTML = `
      <button class="mp-play-btn" title="Play / Pause">
        <svg class="mp-icon" viewBox="0 0 16 16" width="14" height="14">
          <polygon points="4,2 14,8 4,14" fill="currentColor"/>
        </svg>
      </button>

      <div class="mp-meta">
        <div class="mp-title">${this.i18n.t("Flat.ambient_tour_music")}</div>
      </div>

      <div class="mp-vol">
        <svg viewBox="0 0 16 16" width="14" height="14">
          <path fill="currentColor" d="M3 5h2l3-3v12l-3-3H3V5zm8.5.5a4 4 0 010 5
            .5.5 0 01-.7-.7 3 3 0 000-3.6.5.5 0 01.7-.7z"/>
        </svg>

        <input type="range" class="mp-vol-slider" min="0" max="100" value="${this.volume}" style="width:72px">
      </div>
    `;

    bar.querySelector(".mp-play-btn").addEventListener("click", () => this._togglePlay());
    bar.querySelector(".mp-vol-slider").addEventListener("input", (e) => {
      this.volume = Number(e.target.value);
      if (this.ready) this.player.setVolume(this.volume);
    });

    this._barEl = bar;
    this.container.appendChild(bar);
  }

  _togglePlay() {
    if (!this.ready) return;

    if (this.playing) {
      this.player.pauseVideo();
      this.playing = false;
      this._setIcon("play");
    } else {
      this.player.playVideo();
      this.playing = true;
      this._setIcon("pause");
    }
  }

  _setIcon(state) {
    if (!this._barEl) return;

    const svg = this._barEl.querySelector(".mp-icon");
    svg.innerHTML = "";

    if (state === "pause") {
      const r1 = document.createElementNS("http://www.w3.org/2000/svg", "rect");
      r1.setAttribute("x", "4");
      r1.setAttribute("y", "2");
      r1.setAttribute("width", "3");
      r1.setAttribute("height", "12");
      r1.setAttribute("fill", "currentColor");

      const r2 = document.createElementNS("http://www.w3.org/2000/svg", "rect");
      r2.setAttribute("x", "9");
      r2.setAttribute("y", "2");
      r2.setAttribute("width", "3");
      r2.setAttribute("height", "12");
      r2.setAttribute("fill", "currentColor");

      svg.appendChild(r1);
      svg.appendChild(r2);
    } else {
      const poly = document.createElementNS("http://www.w3.org/2000/svg", "polygon");
      poly.setAttribute("points", "4,2 14,8 4,14");
      poly.setAttribute("fill", "currentColor");
      svg.appendChild(poly);
    }
  }

  async init() {
    this._renderBar();
    this.onReady = () => this._setIcon(this.autoplay ? "pause" : "play");
    await super.init();

    if (!this.autoplay) {
      const resume = () => {
        if (this.ready) {
          this.player?.playVideo();
          this.playing = true;
          this._setIcon("pause");
        }
      };
      document.addEventListener("touchstart", resume, { once: true });
      document.addEventListener("click", resume, { once: true });
    }
  }

  destroy() {
    this._barEl?.remove();
    this._barEl = null;
    super.destroy();
  }
}
