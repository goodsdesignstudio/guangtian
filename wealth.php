<!DOCTYPE html>
<html lang="zh-Hant">

<head>
  <script>
    const wealthReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)")
    const wealthConnection = navigator.connection
    const wealthDesktopLogoUrl = "images/wealth_mp4/wealth-banner-logo-1920.webm?v=compressed-alpha"

    function canWealthAutoplayVideo() {
      if (wealthReducedMotion.matches) return false
      return !(wealthConnection && (wealthConnection.saveData || /2g|3g/.test(wealthConnection.effectiveType || "")))
    }

    const wealthLogoReady = prepareWealthLogo()

    async function prepareWealthLogo(webpOnly = false, allowPhoneSequence = true) {
      if (wealthReducedMotion.matches) return null

      // 螢幕短邊也涵蓋橫向手機，以及 viewport meta 尚未解析時的初始寬度。
      const isPhone = Math.min(screen.width, screen.height) < 640
        || window.matchMedia("(max-width: 39.99875em)").matches

      // 所有首屏格式共用等待上限，下載過慢時顯示靜態標誌。
      const controller = new AbortController()
      const timeout = setTimeout(() => controller.abort(), 5000)
      const signal = controller.signal

      try {
        if (!webpOnly) {
          if (allowPhoneSequence && isPhone) {
            const sequence = await loadPhoneLogoSequence(signal)
            if (sequence || signal.aborted) return sequence

            if (navigator.vendor.startsWith("Apple")) {
              const stacked = await loadStackedLogo("images/wealth_mp4/wealth-banner-logo-stacked.mp4?v=1")
              if (stacked) return stacked
            }
          }

          if (isPhone) {
            const avif = await loadLogo(new Image(), "images/wealth-banner-logo-800.avif?v=1", "load", signal)
            if (avif && hasClearOpening(avif)) return avif
          }

          const video = document.createElement("video")
          if (!signal.aborted && video.canPlayType('video/webm; codecs="vp9"')) {
            video.preload = "auto"
            video.muted = true
            video.playsInline = true
            const webmUrl = isPhone ? "images/wealth_mp4/wealth-banner-logo.webm?v=1400" : wealthDesktopLogoUrl
            const webm = await loadLogo(video, webmUrl, "canplaythrough", signal)
            if (webm && hasClearOpening(webm)) return webm
            video.removeAttribute("src")
            video.load()
          }
          if (!isPhone) return null
        }

        return await loadLogo(new Image(), "images/wealth-banner-logo-motion-v2.webp?v=compressed", "load", signal)
      } finally {
        clearTimeout(timeout)
      }
    }

    async function loadPhoneLogoSequence(signal) {
      const frameWidth = 480
      const frameHeight = 245
      const frameCount = 109
      const frameDuration = 1000 / 24
      const columns = 4
      const framesPerSheet = 16
      const canvas = document.createElement("canvas")
      canvas.width = frameWidth
      canvas.height = frameHeight
      const context = canvas.getContext("2d")
      if (!context) return null

      // 將連續透明影格排進七張圖集，減少首屏圖片請求。
      const sheetCount = Math.ceil(frameCount / framesPerSheet)
      const sheets = await Promise.all(Array.from({ length: sheetCount }, async (_, index) => {
        const number = String(index + 1).padStart(2, "0")
        const url = "images/wealth-banner-logo-frames/sheet-" + number + ".webp"
        return loadLogo(new Image(), url, "load", signal)
      }))
      if (sheets.some(sheet => !sheet)) return null

      // ImageBitmap 會保留解碼結果；Safari 對不在文件中的圖片可能在繪製時重新解碼。
      let bitmaps
      try {
        bitmaps = await Promise.all(sheets.map(sheet => window.createImageBitmap
          ? createImageBitmap(sheet)
          : sheet.decode().then(() => sheet)))
      } catch {
        return null
      }
      sheets.length = 0
      if (signal.aborted) {
        release()
        return null
      }

      function release() {
        for (const bitmap of bitmaps) bitmap?.close?.()
        bitmaps.length = 0
      }

      canvas.playLogo = () => new Promise((resolve, reject) => {
        let frame = 0
        let nextFrameAt = 0

        function draw(now) {
          if (!canvas.isConnected || wealthReducedMotion.matches) {
            finish()
            return
          }
          if (now < nextFrameAt) {
            requestAnimationFrame(draw)
            return
          }

          const sheetIndex = Math.floor(frame / framesPerSheet)
          const position = frame % framesPerSheet
          const x = (position % columns) * frameWidth
          const y = Math.floor(position / columns) * frameHeight
          try {
            context.clearRect(0, 0, frameWidth, frameHeight)
            context.drawImage(bitmaps[sheetIndex], x, y, frameWidth, frameHeight, 0, 0, frameWidth, frameHeight)
          } catch (error) {
            release()
            reject(error)
            return
          }

          frame += 1
          if (frame === frameCount) {
            finish()
            return
          }
          if (frame % framesPerSheet === 0) {
            bitmaps[sheetIndex].close?.()
            bitmaps[sheetIndex] = null
          }

          // 每次只前進一幀，卡頓後保留最短顯示時間，不追趕累積的時間差。
          nextFrameAt = frame === 1
            ? now + frameDuration
            : Math.max(nextFrameAt + frameDuration, now + frameDuration * .75)
          requestAnimationFrame(draw)
        }

        function finish() {
          // Canvas 保留最後一幀，圖集可釋放。
          release()
          resolve()
        }

        requestAnimationFrame(draw)
      })
      return canvas
    }

    function loadLogo(media, url, readyEvent, signal) {
      if (signal.aborted) return Promise.resolve(null)
      if (media instanceof HTMLImageElement) media.fetchPriority = "high"

      return new Promise(resolve => {
        const ready = () => finish(media)
        const fail = () => finish(null)
        media.addEventListener(readyEvent, ready, { once: true })
        media.addEventListener("error", fail, { once: true })
        signal.addEventListener("abort", fail, { once: true })
        media.src = url

        function finish(result) {
          media.removeEventListener(readyEvent, ready)
          media.removeEventListener("error", fail)
          signal.removeEventListener("abort", fail)
          if (!result) media.removeAttribute("src")
          resolve(result)
        }
      })
    }

    async function loadStackedLogo(url) {
      // 影片上半為彩色、下半為透明遮罩，逐幀以 WebGL 合成為透明畫面。
      const canvas = document.createElement("canvas")
      canvas.width = 800
      canvas.height = 408
      // 保留繪圖緩衝，播畢後重新合成頁面時最後一幀仍在。
      const gl = canvas.getContext("webgl", { antialias: false, preserveDrawingBuffer: true })
      if (!gl) return null

      const video = document.createElement("video")
      video.muted = true
      video.playsInline = true
      video.preload = "auto"

      // 自有等待上限，逾時後仍留時間給後續格式。
      const controller = new AbortController()
      const timeout = setTimeout(() => controller.abort(), 2500)
      const loading = loadLogo(video, url, "loadeddata", controller.signal)
      // iOS 需呼叫 play() 才會開始下載影片資料。
      video.play().catch(() => controller.abort())
      const loaded = await loading
      clearTimeout(timeout)
      video.pause()
      if (!loaded) {
        video.load()
        return null
      }
      video.currentTime = 0

      const program = gl.createProgram()
      for (const [type, source] of [
        [gl.VERTEX_SHADER, "attribute vec2 p;varying vec2 uv;void main(){uv=vec2(p.x*.5+.5,.5-p.y*.5);gl_Position=vec4(p,0.,1.);}"],
        [gl.FRAGMENT_SHADER, "precision mediump float;uniform sampler2D t;varying vec2 uv;void main(){float a=texture2D(t,vec2(uv.x,.5+uv.y*.5)).r;gl_FragColor=vec4(texture2D(t,vec2(uv.x,uv.y*.5)).rgb*a,a);}"]
      ]) {
        const shader = gl.createShader(type)
        gl.shaderSource(shader, source)
        gl.compileShader(shader)
        gl.attachShader(program, shader)
      }
      gl.linkProgram(program)
      if (!gl.getProgramParameter(program, gl.LINK_STATUS)) return null
      gl.useProgram(program)
      gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer())
      gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW)
      const position = gl.getAttribLocation(program, "p")
      gl.enableVertexAttribArray(position)
      gl.vertexAttribPointer(position, 2, gl.FLOAT, false, 0, 0)
      gl.bindTexture(gl.TEXTURE_2D, gl.createTexture())
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE)
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE)
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR)

      const draw = () => {
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, video)
        gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4)
      }
      const tick = () => {
        draw()
        if (video.paused || video.ended) return
        if (video.requestVideoFrameCallback) video.requestVideoFrameCallback(tick)
        else requestAnimationFrame(tick)
      }
      video.addEventListener("ended", draw)

      canvas.logoVideo = video
      canvas.playLogo = async () => {
        await video.play()
        tick()
      }
      return canvas
    }

    function hasClearOpening(media) {
      // 透明素材的首幀全透明，藉此過濾只能輸出不透明畫面的解碼器。
      const canvas = document.createElement("canvas")
      canvas.width = canvas.height = 1
      const context = canvas.getContext("2d")
      if (!context) return false

      try {
        context.drawImage(media, 0, 0, 1, 1)
        return context.getImageData(0, 0, 1, 1).data[3] < 16
      } catch {
        return false
      }
    }
  </script>
  <?php include 'html_head.php'; ?>
  <style>
    .onePageWealthWrap {
      --wealth-soft-heading-color: rgb(252 70 45 / 12%);
      --wealth-signup-yellow: #ffbc00;
      --wealth-section-padding-top: clamp(60px, 8.5vw, 124px);
      /* 桌機白底依 1.5 倍圖稿換算，按鈕沿用原有縮放比例。 */
      --wealth-countdown-base-width: clamp(492px, calc(492px + (100vw - 820px) * 144 / 620), 636px);
      --wealth-countdown-width: calc(var(--wealth-countdown-base-width) * 803 / 1.5 / 636);
      --wealth-countdown-unit: calc(var(--wealth-countdown-base-width) * 574 / 636 / 636);
      --wealth-countdown-height: calc(var(--wealth-countdown-base-width) * 98 / 636);
      --wealth-countdown-bottom: calc(clamp(20px, 100vw / 48, 40px) - 16px + env(safe-area-inset-bottom));
      --wealth-countdown-clearance: calc(var(--wealth-countdown-height) + var(--wealth-countdown-bottom) + 12px);

      @media (width > 1920px) {
        --wealth-countdown-base-width: calc(100vw * 636 / 1920);
      }

      @media (max-width: 900px) {
        --wealth-countdown-width: 353px;
        --wealth-countdown-unit: calc(var(--wealth-countdown-width) / 636);
        --wealth-countdown-height: 60px;
        --wealth-countdown-bottom: calc(5px + env(safe-area-inset-bottom));
      }

      /* 基礎樣式降低權重，讓後方各區塊與響應式設定可直接覆寫。 */
      :where(&) {
        &.programOutWrap {
          margin-bottom: -100px;

          .bannerWrap {
            position: relative;
            z-index: 0;

            .banner {
              &>img {
                display: block;
                width: 100%;
                height: 100%;
                object-fit: cover;
              }
            }

          }
        }

        .wealthWrap {
          position: relative;

          .wealth-area-1 {
            padding: 180px 0 8px;
            margin-bottom: var(--wealth-animation-clearance, 0px);
            position: relative;
            z-index: 1;

            .deco-mb-2026 {
              display: none;
            }

            .title {
              margin-bottom: -400px;
              text-align: center;
              position: relative;
              z-index: 1;
            }

            .shine {
              text-align: center;
              margin-bottom: -1200px;
              position: relative;
              z-index: 0;
              animation: cele-deco-rotate 30s linear infinite;
            }

            .sun {
              position: relative;
              z-index: 1;
              text-align: center;
            }

            .cloud-container {
              position: relative;
              margin-top: -300px;
              margin-bottom: 0;
              z-index: 1;

              .bg-area {
                position: relative;
                clip-path: inset(-100vmax -100vmax 0);

                /* 遮住雲層位移時可能露出的紅包底緣。 */
                &::after {
                  content: "";
                  position: absolute;
                  inset: auto 0 0;
                  height: clamp(56px, 6vw, 112px);
                  background: linear-gradient(to bottom, transparent, #fa7a18 16px);
                  z-index: 4;
                  pointer-events: none;
                }

                &> :is(.one, .two, .three)>img {
                  width: 100%;
                }

                .one {
                  position: relative;
                  z-index: 0;
                  margin-bottom: -800px;
                }

                .two {
                  position: relative;
                  z-index: 1;
                  margin-bottom: -700px;
                }

                .red-envelope {
                  position: relative;
                  clip-path: inset(-100vmax -100vmax var(--wealth-envelope-trim, 0px));
                  width: fit-content;
                  margin: 0 auto -1020px;
                  z-index: 2;

                  .close {
                    position: absolute;
                    top: 200px;
                  }

                  .opened {
                    opacity: 0;
                    position: relative;

                    .money {
                      opacity: 0;
                    }

                    .money-1 {
                      position: absolute;
                      width: max-content;
                      top: -376px;
                      left: 50%;
                      transform: translateX(-50%) translateY(20px);
                      z-index: 2;
                    }

                    .money-2 {
                      position: absolute;
                      width: max-content;
                      top: -405px;
                      left: 15%;
                      transform: translateX(-50%) translateY(20px);
                      z-index: 1;
                    }

                    .money-3 {
                      position: absolute;
                      width: max-content;
                      top: -405px;
                      left: 85%;
                      transform: translateX(-50%) translateY(20px);
                    }
                  }
                }

                .three {
                  position: relative;
                  z-index: 3;
                }
              }
            }
          }

          .c-qa-area {
            text-align: center;
            padding-bottom: 330px;

            .head {
              margin-bottom: 50px;
            }

            .qaList {
              max-width: 780px;
              margin: 0 auto;

              & li {
                position: relative;
                border-bottom: 2px solid #e8b356;
                padding: 60px 0 40px;
                cursor: pointer;
              }

              & li.is-open {
                .arrow {
                  .cls-1 {
                    fill: #ffffff;
                    stroke: #e8b356;
                  }

                  .cls-2 {
                    stroke: #e8b356;
                    transform: rotate(-180deg);
                  }
                }
              }

              .title {
                font-weight: 600;
                font-size: 24px;
                letter-spacing: 5px;
                line-height: 1.5;
                color: #ffffff;
              }

              .answer {
                font-size: 16px;
                letter-spacing: 1px;
                line-height: 2;
                color: #ffffff;
                margin-top: 30px;
                display: none;
              }

              .arrow {
                z-index: 9;
                position: absolute;
                left: 50%;
                transform: translate(-50%, 50%);
                bottom: 0;
                cursor: pointer;
              }

              .arrow:hover {
                .cls-1 {
                  fill: #ffffff;
                }

                .cls-2 {
                  stroke: #efb970;
                }
              }

              .arrow {
                .cls-1 {
                  fill: #efb970;
                  stroke: #efb970;
                  stroke-miterlimit: 10;
                  transition: all 0.3s;
                }

                .cls-2 {
                  fill: none;
                  stroke: #ffffff;
                  stroke-linejoin: round;
                  stroke-width: 1px;
                  transform-origin: center;
                  transition: all 0.3s;
                }
              }
            }
          }
        }

        @media print,
        screen and (max-width: 74.99875em) {
          &.programOutWrap {
            .bannerWrap {
              .title-container {
                top: 11%;
                left: 13%;

              }

            }
          }
        }

        @media print,
        screen and (max-width: 64.06125em) {
          &.programOutWrap {
            .bannerWrap {
              .title-container {
                top: 40px;
                left: 50px;
                z-index: 4;

              }

            }
          }

          .c-qa-area {
            text-align: center;
            margin: 190px auto 0px;
            padding: 0px 0 150px;

            .head {
              border-bottom: none;
              padding-bottom: 20px;
              margin-bottom: 50px;
            }

            .qaList {
              padding: 0 20px;
              margin-bottom: 50px;

              & li {
                padding: 50px 0;
                border-width: 1px;
              }

              .title {
                font-weight: 500;
                letter-spacing: 2px;
              }

              .answer {
                font-size: 14px;
                margin-top: 20px;
              }
            }
          }

          .wealthWrap {
            padding: 0px 0 250px;
            position: relative;

            .wealth-area-1 {
              --wealth-mobile-scene-unit: calc(100vw / 375 * var(--wealth-mobile-scene-scale, 1));
              padding-top: clamp(40px, 10.66667vw, 150px);
              padding-bottom: 0;

              .deco-mb-2026 {
                display: block;
                visibility: hidden; /* 暫時隱藏動畫區右上方被遮住的裝飾紅包。 */
                position: absolute;
                z-index: 2;
                top: 0;
                right: 20%;
                transform: translateY(-70%);
                width: 15vw;

                & img {
                  width: 100%;
                }
              }

              .title {
                margin: auto;
                margin-top: calc(84/3.75*1vw);
                width: calc(180 * var(--wealth-mobile-scene-unit));
              }

              .shine {
                margin: auto;
                margin-top: calc(-110 * var(--wealth-mobile-scene-unit));
                width: calc(315 * var(--wealth-mobile-scene-unit));
              }

              .sun {
                width: calc(206 * var(--wealth-mobile-scene-unit));
                margin: auto;
                margin-top: calc(-217 * var(--wealth-mobile-scene-unit));
              }

              .cloud-container {
                margin: unset;
                margin-top: calc(-160 * var(--wealth-mobile-scene-unit));

                .bg-area {
                  .one {
                    margin: unset;
                    margin-top: calc(30 * var(--wealth-mobile-scene-unit));
                    transform: translateY(40px);
                  }

                  .two {
                    margin: unset;
                    margin-top: calc(-125 * var(--wealth-mobile-scene-unit));
                    transform: translateY(20px);
                  }

                  .red-envelope {
                    margin: auto;
                    margin-top: calc(-115 * var(--wealth-mobile-scene-unit));

                    .close {
                      top: calc(39 * var(--wealth-mobile-scene-unit));
                    }

                    .opened {
                      .rea-pack-2026 {
                        width: calc(105 * var(--wealth-mobile-scene-unit));
                      }

                      .money-1 {
                        top: calc(-67 * var(--wealth-mobile-scene-unit));
                        width: calc(83 * var(--wealth-mobile-scene-unit));
                      }

                      .money-2 {
                        top: calc(-84 * var(--wealth-mobile-scene-unit));
                        width: calc(139 * var(--wealth-mobile-scene-unit));
                      }

                      .money-3 {
                        top: calc(-84 * var(--wealth-mobile-scene-unit));
                        width: calc(133 * var(--wealth-mobile-scene-unit));
                      }
                    }
                  }

                  .three {
                    margin-top: calc(-195 * var(--wealth-mobile-scene-unit));
                  }
                }
              }
            }

            .c-qa-area {
              margin: 190px auto 0px;
              padding: 0px;

              .qaList {
                max-width: 83%;

                & li {
                  border-bottom: 2px solid #ffc97b;
                }

                .title {
                  font-size: 23px;
                }

                .answer {
                  text-align: left;
                  font-size: 14px;
                }
              }
            }
          }
        }

        @media print,
        screen and (max-width: 39.99875em) {
          &.programOutWrap {

            .bannerWrap {
              .title-container {
                position: absolute;

              }
            }
          }
        }
      }

      /* 財神借庫主視覺 */
      .bannerWrap.wealth-banner {
        position: relative;
        z-index: 0;
        height: 100svh;
        background-color: #211b13;

        .banner {
          width: 100%;
          height: 100%;

          &::after {
            content: "";
            position: absolute;
            inset: 0;
            background: rgb(0 0 0 / 20%);
            pointer-events: none;
          }

          &>video,
          & img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
          }
        }

        .title-container {
          position: absolute;
          top: 44%;
          left: 50%;
          width: min(54%, 96svh);
          max-width: 110svh;
          transform: translate(-50%, -50%);

          :is(img, video, canvas) {
            display: block;
            width: 100%;
            height: auto;
          }

          @media (prefers-reduced-motion: no-preference) {
            :is(img, video, canvas) {
              transition: opacity 180ms ease-out;
              mask-image: linear-gradient(to right, transparent 1.5%, #000 6%, #000 94%, transparent 98.5%);
            }

            &[data-logo-pending] :is(img, video, canvas) {
              opacity: 0;
            }
          }
        }

        @media (max-height: 950px) and (min-width: 40em) {
          .title-container {
            width: min(54%, 76svh);
          }
        }

        @media (width > 64em) {
          .title-container {
            width: min(62.5vw, 1200px);
            max-width: none;
          }
        }

        @media (max-width: 39.99875em) {
          width: 100%;
          height: auto;
          aspect-ratio: 375 / 667;
          max-height: 100svh;

          .title-container {
            width: 84%;
          }
        }
      }

      .wealthWrap {
        --wealth-story-top: #faa065;
        --wealth-intro-top: #fa862e;
        background-color: #fa7a18;
        background-image: linear-gradient(to top, #ffead7 250px, transparent 250px);
      }

      .wealthWrap::before,
      .wealth-intro-area::before {
        content: "";
        position: absolute;
        z-index: 0;
        bottom: calc(100% - 2px);
        left: 0;
        width: 100%;
        aspect-ratio: 1921 / 79.5;
        background-color: var(--wealth-story-top);
        -webkit-mask: url("images/wealth_deco.svg") center / 100% 100% no-repeat;
        mask: url("images/wealth_deco.svg") center / 100% 100% no-repeat;
        pointer-events: none;
      }

      /* 一頁式區塊 */
      .wealth-section {
        width: min(1120px, 90%);
        margin: 0 auto;
        padding: var(--wealth-section-padding-top) 0 clamp(60px, 9vw, 140px);
        text-align: center;
        color: #fff;

        &>.head {
          font-size: clamp(28px, 4vw, 50px);
          font-weight: 700;
          margin-bottom: clamp(40px, 3.5vw, 56px);
          letter-spacing: .24em;
          text-indent: .24em;
          text-wrap: balance;

          .subhead {
            display: block;
            margin-top: 24px;
            font-size: clamp(18px, 2.1vw, 26px);
            font-weight: 400;
            letter-spacing: .16em;
            text-indent: .16em;
          }
        }

        &>.content {
          max-width: 42em;
          margin: 0 auto;
          line-height: 2;
          letter-spacing: 1.5px;
        }
      }

      /* 典故 */
      .wealth-origin-area {
        position: relative;
        isolation: isolate;
        overflow: clip;
        width: 100%;
        min-height: 50.8vw;
        padding: clamp(66px, 9.5vw, 184px) 12% clamp(76px, 11vw, 212px) 52%;
        background: #231609 url("images/wealth-origin.webp") center / cover no-repeat;
        color: #fff;

        .origin-copy {
          display: flex;
          flex-direction: column;
          align-items: start;
          gap: clamp(22px, 5.5vw, 106px);
          margin-left: auto;
          writing-mode: vertical-rl;
          inline-size: 21em;
          font-size: clamp(16px, 1.25vw, 24px);
        }

        .origin-title {
          display: flex;
          align-items: center;
          align-self: center;
          gap: .27em;
          margin: 0;
          color: #efb958;
          font-size: clamp(34px, 3.2vw, 62px);
          font-weight: 700;
          line-height: 1;

          &>span {
            padding-inline-start: .12em;
            letter-spacing: .12em;

            @media (min-width: 48em) {
              translate: -.09em 0;
            }
          }

          &::before,
          &::after {
            content: "";
            width: 1.2em;
            height: .62em;
            background-color: currentColor;
            mask: url("images/match-title-deco-1.svg") center / contain no-repeat;
          }

          &::after {
            mask-image: url("images/match-title-deco-2.svg");
          }
        }

        .origin-content {
          font-size: inherit;
          line-height: 2.2;
          letter-spacing: .08em;

          p {
            margin: 0;
            line-height: inherit;
          }
        }

        .origin-en {
          position: absolute;
          z-index: -1;
          right: 0;
          bottom: -.19em;
          color: rgb(255 255 255 / 28%);
          font-family: "Syne", sans-serif;
          font-size: 11.8vw;
          font-weight: 800;
          line-height: 1;
          pointer-events: none;
        }

        @media (max-width: 47.99875em) {
          padding: 72vw max(52px, 7%) 76px;
          background-image: linear-gradient(to bottom, transparent 24vw, #231609 91vw), url("images/wealth-origin.webp");
          background-position: center, left top;
          background-size: 100% 100%, 200% auto;

          .origin-copy {
            display: grid;
            gap: 22px;
            margin: 0;
            inline-size: auto;
            writing-mode: horizontal-tb;
            text-align: center;
          }

          .origin-title {
            justify-content: center;

            &::before,
            &::after {
              width: .85em;
              rotate: -90deg;
            }
          }

          .origin-content p {
            text-wrap: balance;
          }

          .origin-en {
            right: 4%;
            font-size: 15vw;
          }
        }
      }

      /* 借庫介紹 */
      .wealth-intro-area {
        width: 100%;
        position: relative;
        z-index: 2;
        padding-top: clamp(72px, 10vw, 192px);
        padding-bottom: clamp(180px, 11.5vw, 220px);
        background: linear-gradient(var(--wealth-intro-top), #fa7a18);

        &::before {
          background-color: var(--wealth-intro-top);
        }

        &>.head,
        &>.content,
        &>.wealth-join-btn {
          position: relative;
          z-index: 1;
        }

        &>.head {
          width: 90%;
          margin: 0 auto clamp(56px, 5vw, 96px);
          color: #f6e2aa;

          @media (width > 500px) {
            > br {
              display: none;
            }
          }

          @media (max-width: 39.99875em) {
            line-height: 1.35;
          }

          @media (max-width: 350px) {
            font-size: min(28px, 8.5vw);
          }
        }

        &>.content {
          width: 78%;
          max-width: 1000px;
          font-size: clamp(16px, 1.25vw, 24px);
          line-height: 2.3;
        }

        &>.wealth-join-btn {
          display: inline-block;
          margin-top: clamp(64px, 7vw, 134px);
          padding: .8em 2em;
          border: 0;
          background: var(--wealth-signup-yellow);
          color: #fff;
          font-size: clamp(18px, 1.67vw, 32px);
          font-weight: 700;
          letter-spacing: .24em;
          text-indent: .24em;
          clip-path: polygon(1em 0, calc(100% - 1em) 0, 100% 35%, calc(100% - .1em) 50%, 100% 65%, calc(100% - 1em) 100%, 1em 100%, 0 65%, .1em 50%, 0 35%);
          transition: background-color .3s;

          &:hover {
            background: #fc462d;
          }
        }

        .red-envelope-deco {
          position: absolute;
          z-index: 0;
          pointer-events: none;

          &>img {
            display: block;
            width: 100%;
          }

          &.one {
            top: 23%;
            left: 10%;
            width: 16.5%;
          }

          &.two {
            top: 27%;
            right: 10%;
            width: 11.5%;
          }

          &.three {
            bottom: 18%;
            left: 23%;
            width: 10%;
          }

          &.four {
            bottom: 5%;
            right: 17%;
            width: 16%;
          }
        }

        @media (min-width: 40em) and (max-width: 63.99875em) {
          .red-envelope-deco {
            &.one {
              top: 48px;
              left: 2%;
              width: 12%;
            }

            &.two {
              top: 64px;
              right: 2%;
              width: 9%;
            }

            &.three {
              bottom: 64px;
              left: 18%;
              width: 9%;
            }

            &.four {
              bottom: 24px;
              right: 14%;
              width: 14%;
            }
          }
        }

        @media (max-width: 39.99875em) {
          padding-top: 52px;
          padding-bottom: 128px;
          overflow-x: clip;

          &>.wealth-join-btn {
            margin-top: 32px;
          }

          .red-envelope-deco {
            &.one {
              top: 36px;
              left: -2%;
            }

            &.two {
              top: 76px;
              right: -2%;
              width: 13%;
            }

            &.three {
              bottom: 56px;
              left: 18%;
              width: 12.75%;
            }

            &.four {
              bottom: 16px;
              right: 12%;
              width: 18.7%;
            }
          }
        }
      }

      /* 道教第一盛事 */
      .wealth-story-area.wealth-section {
        position: relative;
        isolation: isolate;
        width: 100%;
        padding-top: clamp(120px, 10.2vw, 196px);
        padding-bottom: clamp(100px, 12vw, 268px);
        background: linear-gradient(var(--wealth-story-top), #fa9448);

        &>.head.has-backdrop {
          margin-bottom: clamp(40px, calc(48/19.2*1vw), 48px);
          letter-spacing: 0;
          text-indent: 0;

          .head-en {
            width: fit-content;
            transform: translate(-50%, -54%);
            color: rgb(255 255 255 / 12%);
            font-size: clamp(25.92px, 7.56vw, 144.72px);
            line-height: .9;
            white-space: nowrap;
            text-align: center;
            text-transform: uppercase;
          }

          .head-ch {
            display: inline-flex;
            gap: 0;
            letter-spacing: 0;
            text-indent: 0;
            transform: translateY(calc(clamp(2px, .56vw, 10.7px) - .825em));

            &>span {
              display: grid;
              place-items: center;
              width: 1.65em;
              height: 1.65em;
              padding-top: 4px;
              background: url("images/premier_title_bg.svg") center / contain no-repeat;
              color: #fa7a18;
            }
          }

          @media (max-width: 600px) {
            .head-en {
              transform: translate(-50%, -90%);
              font-size: clamp(21.6px, 7.56vw, 45.36px);
            }

            .head-ch {
              transform: translateY(-10px);
            }
          }
        }

        &>.content {
          width: 86%;
          max-width: 1100px;
          font-size: clamp(16px, 1.25vw, 24px);
          line-height: 2.4;

          &+p {
            margin-top: clamp(32px, 2.7vw, 52px);
          }
        }

        .match-container {
          margin: clamp(72px, 7.3vw, 140px) auto 0;
          width: 94%;
          scroll-margin-top: clamp(80px, 7vw, 120px);
          text-align: start;
        }

        .matchList video,
        .match-openWrap video {
          display: block;
          width: 100%;
          height: 100%;
          object-fit: cover;
          pointer-events: none;
        }

        .matchList {
          .item {
            display: block;
            width: 100%;
            padding: 0;
            color: #fff;
            cursor: pointer;
          }

          .repeat-layer {
            pointer-events: none;

            &>svg {
              display: block;
              width: 100%;
              height: 100%;
            }
          }

          .pic-area,
          .pic,
          .borderbox {
            display: block;
          }

          .pic-area .pic {
            position: relative;
            height: clamp(420px, 39vw, 750px);
            -webkit-mask: url("images/wealth-story-mask.svg") center / 100% 100% no-repeat;
            mask: url("images/wealth-story-mask.svg") center / 100% 100% no-repeat;

            video {
              position: absolute;
              inset: 0;
              opacity: 0;
              transition: opacity .25s ease;

              &.is-playing {
                opacity: 1;
              }
            }

            &::after {
              content: "";
              position: absolute;
              inset: 0;
              background: rgb(0 0 0 / 45%);
            }
          }

          .title {
            font-size: clamp(28px, 2.45vw, 47px);
            right: 20%;

            i {
              font-size: 1.15em;
            }
          }

          .arrow {
            left: 10%;
            width: clamp(32px, 2.1vw, 40px);

            &>img {
              display: block;
              width: 100%;
              transform: scaleX(-1);
            }
          }

          .content {
            display: none;
          }
        }

        .match-openWrap {
          visibility: hidden;
          transition: clip-path .6s cubic-bezier(.65, .05, .36, 1), visibility 0s .6s;

          &.is-open {
            visibility: visible;
            transition-delay: 0s;
          }

          .bg {
            position: relative;
            background: #000;

            &::after {
              content: "";
              position: absolute;
              inset: 0;
              background: rgb(0 0 0 / 55%);
            }
          }

          .close {
            z-index: 2;
            padding: 0;
            cursor: pointer;

            &>img {
              transform: scaleX(-1);
            }
          }

          .article-area {
            max-height: 80%;

            .content {
              margin-right: clamp(32px, 4.7vw, 90px);
              max-width: 50vw;
              font-size: clamp(16px, 1.25vw, 24px);
            }
          }
        }

        @media (max-width: 63.99875em) {
          .match-container {
            width: min(83%, 360px);
          }

          .matchList {
            display: block;

            .repeat-layer {
              display: none;
            }

            &>li {
              width: 100%;
              margin: 0;

              .item {
                --story-corner-mask: radial-gradient(circle at top left, transparent 25.55px, #000 26px), radial-gradient(circle at top right, transparent 25.55px, #000 26px);
                position: relative;
                height: 174px;
                overflow: hidden;
                -webkit-mask-image: var(--story-corner-mask);
                mask-image: var(--story-corner-mask);
                -webkit-mask-composite: source-in;
                mask-composite: intersect;
                mask-repeat: no-repeat;
                transition: height .45s cubic-bezier(.65, .05, .36, 1);
              }

              button.item {
                transform: none;
              }

              &.is-open .item {
                height: 580px;
              }
            }

            .pic-area {
              position: absolute;
              inset: 0;
              -webkit-mask-image: var(--story-corner-mask);
              mask-image: var(--story-corner-mask);
              -webkit-mask-composite: source-in;
              mask-composite: intersect;
              mask-repeat: no-repeat;

              .borderbox {
                border: 27px solid transparent;
                border-image: url("images/wealth-story-border.svg") 27 / 27px / 0 stretch;

                img {
                  display: none;
                }
              }

              .pic {
                height: 100%;
                -webkit-mask: none;
                mask: none;
              }
            }

            .title {
              top: 42px;
              left: 0;
              right: auto;
              width: 100%;
              transform: translateY(-50%);
              writing-mode: horizontal-tb;
              text-align: center;
              font-size: 28px;

              i {
                margin: 0 10px;
              }
            }

            .arrow {
              top: auto;
              bottom: 13px;
              left: 50%;
              transform: translateX(-50%) rotate(-90deg);
              transition: transform .45s cubic-bezier(.65, .05, .36, 1);

              &>img {
                transform: none;
              }
            }

            .content {
              display: block;
              position: absolute;
              top: 150px;
              left: 50%;
              width: auto;
              height: 280px;
              padding: 0;
              color: #fff;
              font-size: 16px;
              letter-spacing: 1px;
              line-height: 1.8;
              writing-mode: vertical-rl;
              text-align: start;
              opacity: 0;
              visibility: hidden;
              transform: translate(-50%, 16px);
              transition: opacity .25s ease, transform .35s ease, visibility 0s .35s;
            }

            .is-open {
              .content {
                opacity: 1;
                visibility: visible;
                transform: translate(-50%, 0);
                transition-delay: .16s, .16s, 0s;
              }

              .arrow {
                transform: translateX(-50%) rotate(90deg);
              }
            }
          }

          .match-openWrap {
            display: none;
          }
        }

        @media (prefers-reduced-motion: reduce) {

          .matchList .item,
          .matchList .content,
          .matchList .arrow,
          .matchList .pic-area .pic video,
          .match-openWrap {
            transition: none;
          }
        }
      }

      /* 花絮按鈕 */
      .wealth-gallery-btn {
        padding: 10px 20px;
        cursor: pointer;
      }

      .wealth-page-share {
        --wealth-share-label-color: #fff;
        --wealth-top-bottom: 45px;
        display: grid;
        align-content: end;
        width: 100px;
        padding-bottom: var(--wealth-top-bottom);
        visibility: hidden;
        pointer-events: none;
        transform: translateX(200px);
        transition: none;

        @media (prefers-reduced-motion: no-preference) {
          transition: transform 500ms ease-in-out, visibility 0s 500ms;
        }

        &:is(.is-visible, .is-top-only) {
          visibility: visible;
          transform: none;
          transition-delay: 0s;

          .share-top {
            pointer-events: auto;
          }
        }

        &.is-visible {
          :is(.shareList a, .share-copy, .share-video) {
            pointer-events: auto;
          }
        }

        &.is-top-only .share-area {
          visibility: hidden;
          transform: translateX(200px);
          transition-delay: 0s, 500ms;
        }

        .share-area {
          position: relative;

          @media (prefers-reduced-motion: no-preference) {
            transition: transform 500ms ease-in-out, visibility 0s;
          }
        }

        &.is-over-light-section {
          --wealth-share-label-color: #ec6531;
        }

        .share-label,
        .share-video-title,
        .share-top-label {
          color: var(--wealth-share-label-color);

          @media (prefers-reduced-motion: no-preference) {
            transition: color .3s ease;
          }
        }

        &:is(.is-top-only, .is-top-over-footer) .share-top-label {
          color: #fff;
        }

        .share-label {
          display: inline-block;
          width: 72px;
          aspect-ratio: 72.07 / 21.31;
          vertical-align: middle;
          background-color: currentColor;
          mask: url("images/cd-share.svg") center / contain no-repeat;
        }

        .share-copy {
          display: block;
          margin: 0 auto 15px;
          cursor: pointer;
        }

        .share-video {
          --video-frame-mask:
            radial-gradient(circle at top left, transparent 15px, #000 15.5px),
            radial-gradient(circle at top right, transparent 15px, #000 15.5px);
          display: block;
          margin-top: clamp(24px, 6vh, 46px);
        }

        .share-video-title {
          display: flex;
          justify-content: center;
          gap: .12em;
          margin: 0 0 18px;
          font-family: "Noto Sans TC", sans-serif;
          font-size: clamp(13px, calc(2vw - 6px), 20px);
          font-weight: 700;
          line-height: 1.2;
          white-space: nowrap;

          span:nth-child(1) { transform: translateY(.28em) rotate(-24deg); }
          span:nth-child(2) { transform: rotate(-8deg); }
          span:nth-child(3) { transform: rotate(8deg); }
          span:nth-child(4) { transform: translateY(.28em) rotate(24deg); }
        }

        .share-top {
          display: grid;
          justify-self: center;
          justify-items: center;
          gap: 16px;
          padding: 0;
          cursor: pointer;
        }

        .share-top-label {
          display: flex;
          justify-content: center;
          gap: .06em;
          font-family: "Roboto", sans-serif;
          font-size: 20px;
          font-weight: 700;
          line-height: 1;

          span:first-child { transform: translateY(1px) rotate(-11deg); }
          span:last-child { transform: translateY(1px) rotate(11deg); }
        }

        .share-top:focus-visible {
          outline-color: var(--wealth-share-label-color);
        }

        .share-video-frame,
        .share-video-content {
          mask-image: var(--video-frame-mask);
          mask-composite: intersect;
        }

        .share-video-frame {
          position: relative;
          aspect-ratio: 90 / 156;
          background-color: #e8b356;
        }

        .share-video-content {
          position: absolute;
          inset: 2px;
          background-color: #fff5e8;

          video {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
          }
        }

        .share-copy:hover {
          opacity: .6;
        }

        .share-copy-status:not(:empty) {
          position: absolute;
          top: 100%;
          right: 0;
          padding: 4px 8px;
          background: #fff;
          color: #494949;
          white-space: nowrap;
        }

        @media (min-width: 64em) {
          grid-template-rows: minmax(0, 1fr) auto;
          padding-top: clamp(84px, calc(100vh - 610px), 30vh);

          .share-area {
            display: flex;
            flex-direction: column;
            top: auto;
          }

          .share-video {
            display: flex;
            flex-direction: column;
            min-height: 0;
            margin-bottom: 16px;
          }

          .share-video-title {
            flex: none;
          }

          .share-video-frame {
            min-height: 0;
          }

          .share-copy-status:not(:empty) {
            top: auto;
            bottom: 0;
          }
        }

        @media (min-width: 64em) and (max-width: 80em) {
          right: 8px;
          width: clamp(48px, calc(16vw - 108px), 100px);
        }

        @media (64.06125em < width <= 99.99875em) {
          /* 共用分享欄在此範圍套用 zoom: .9，補償 TOP 的實際尺寸與底部間距。 */
          --wealth-top-bottom: calc(45px / .9);

          .share-top {
            zoom: calc(1 / .9);
          }
        }

        @media (max-width: 63.99875em) {
          --wealth-top-bottom: calc(var(--wealth-countdown-bottom) + var(--wealth-countdown-height) + 45px);
          right: env(safe-area-inset-right, 0px);
          width: 48px;

          .share-area {
            position: absolute;
            inset-inline: 0;
            top: clamp(76px, calc(100svh - var(--wealth-countdown-clearance) - 360px), max(76px, 27svh));
            bottom: var(--wealth-top-bottom);

            .text {
              margin-bottom: 2px;
            }

            .shareList {
              margin-bottom: 0;

              :is(a, .share-copy) {
                display: grid;
                place-items: center;
                width: 44px;
                height: 44px;
                margin: 0 auto;
              }

              img {
                width: 30px;
              }
            }
          }

          .share-label {
            width: 44px;
          }

          .share-video {
            --video-frame-mask:
              radial-gradient(circle at top left, transparent 7px, #000 7.5px),
              radial-gradient(circle at top right, transparent 7px, #000 7.5px);
            width: 44px;
            margin: 12px auto 0;
          }

          .share-video-title {
            margin-bottom: 8px;
            font-size: 10px;
          }

          .share-top svg {
            width: 29px;
            height: 29px;
          }

          .share-top-label {
            font-size: 13px;
          }
        }
      }

      .wealth-countdown-trigger {
        position: absolute;
        top: 0;
        width: 0;
        height: 10vh;
        height: 10lvh;
      }

      .wealth-countdown {
        --countdown-label-size: calc(18 * var(--wealth-countdown-unit));
        --countdown-border: calc(15 * var(--wealth-countdown-unit));
        --countdown-mask-inner-radius: calc(var(--countdown-border) - .5px);
        --countdown-transition: 160ms ease-in;
        position: fixed;
        left: 50%;
        bottom: var(--wealth-countdown-bottom);
        z-index: 30;
        visibility: hidden;
        pointer-events: none;
        transform: translate(-50%, calc(100% + var(--wealth-countdown-bottom)));
        width: min(var(--wealth-countdown-width), calc(100% - 24px));
        min-height: var(--wealth-countdown-height);
        box-sizing: border-box;
        display: grid;
        grid-template-columns: calc(157 * var(--wealth-countdown-unit)) minmax(0, calc(333.3 * var(--wealth-countdown-unit)));
        align-items: center;
        justify-content: center;
        gap: calc(30 * var(--wealth-countdown-unit));
        border: var(--countdown-border) solid transparent;
        font-family: "Noto Sans TC", sans-serif;
        color: #494949;

        @media (width > 900px) {
          justify-content: start;
          padding-inline-start: calc(18 * var(--wealth-countdown-unit));
        }

        @media (prefers-reduced-motion: no-preference) {
          transition: transform var(--countdown-transition), visibility 160ms;
        }

        &::after,
        > * {
          opacity: 0;

          @media (prefers-reduced-motion: no-preference) {
            transition: opacity var(--countdown-transition);
          }
        }

        &.is-visible {
          --countdown-transition: 320ms ease-out;
          visibility: visible;
          pointer-events: auto;
          transform: translateX(-50%);

          &::after,
          > * {
            opacity: 1;
          }
        }

        &::before,
        &::after {
          content: "";
          position: absolute;
          inset: calc(-1 * var(--countdown-border));
          /* 模糊與背景沿用 SVG 縮放後的四個內凹角。 */
          mask:
            radial-gradient(circle at top left, transparent var(--countdown-mask-inner-radius), #000 var(--countdown-border)) top left / 51% 51% no-repeat,
            radial-gradient(circle at top right, transparent var(--countdown-mask-inner-radius), #000 var(--countdown-border)) top right / 51% 51% no-repeat,
            radial-gradient(circle at bottom left, transparent var(--countdown-mask-inner-radius), #000 var(--countdown-border)) bottom left / 51% 51% no-repeat,
            radial-gradient(circle at bottom right, transparent var(--countdown-mask-inner-radius), #000 var(--countdown-border)) bottom right / 51% 51% no-repeat;
          pointer-events: none;
        }

        &::before {
          z-index: -2;
          backdrop-filter: blur(8px);
        }

        &::after {
          z-index: -1;
          border: var(--countdown-border) solid transparent;
          border-image: url("images/countdown-bg.svg") 15 fill stretch;
        }

        .countdown-signup {
          position: relative;
          isolation: isolate;
          display: grid;
          place-items: center;
          min-height: calc(49 * var(--wealth-countdown-unit));
          padding: 0 calc(24 * var(--wealth-countdown-unit));
          color: #fff;
          font-size: var(--countdown-label-size);
          font-weight: 600;
          letter-spacing: .2em;
          white-space: nowrap;

          svg {
            position: absolute;
            z-index: -1;
            inset: 0;
            width: 100%;
            height: 100%;
            fill: #fc462d;
            transition: fill .3s ease;
          }

          &:hover svg,
          &:focus-visible svg {
            fill: var(--wealth-signup-yellow);
          }

          &:focus-visible {
            outline: 2px solid #a32220;
            outline-offset: 4px;
          }
        }

        .countdown-units {
          display: grid;
          grid-template-columns: repeat(4, minmax(0, 1fr));
          gap: calc(18.5 * var(--wealth-countdown-unit));
        }

        .countdown-unit {
          position: relative;
          display: grid;
          place-items: center;
          aspect-ratio: 1;

          svg {
            position: absolute;
            inset: 0;
            display: block;
            width: 100%;
            mask: url("images/dd-progress-mask.svg") center / 100% 100% no-repeat;
            transform: rotate(-90deg);
          }
        }

        .countdown-value {
          position: relative;
          display: flex;
          flex-direction: column;
          align-items: center;
          justify-content: center;
          width: 77%;
          aspect-ratio: 1;
          border-radius: 50%;
          background: #fffaf6;
          font-size: max(8px, calc(10.5 * var(--wealth-countdown-unit)));
          font-weight: 700;
          line-height: 1.1;
        }

        .countdown-number {
          font-family: "Roboto", sans-serif;
          font-size: calc(24.4 * var(--wealth-countdown-unit));
          font-weight: 700;
          font-variant-numeric: tabular-nums;
          line-height: 1;
        }

        .countdown-ended {
          grid-column: 1 / -1;
          justify-self: center;
          margin: 0;
          padding: 6px 20px;
          border-radius: 100px;
          background: #fffaf6;
          text-align: center;
          font-size: var(--countdown-label-size);
          font-weight: 700;
        }

        @media (max-width: 900px) {
          --countdown-label-size: 13px;
          --countdown-border: 7px;
          width: min(var(--wealth-countdown-width), calc(100% - 22px));
          grid-template-columns: clamp(88px, 28.8vw, 108px) minmax(0, 1fr);
          gap: 11px;
          padding-inline: 5px;

          &::after {
            /* 疊加原本 40% 的白底後，合成不透明度約為 60%。 */
            background-color: rgb(255 255 255 / 33.33%);
          }

          .countdown-signup {
            min-height: 34px;
            padding-inline: 0;
          }

          .countdown-units {
            gap: 3px;
          }

          .countdown-unit {
            grid-template-columns: minmax(0, 1fr) 11px;
            aspect-ratio: auto;

            svg {
              position: relative;
              grid-area: 1 / 1;
              aspect-ratio: 1;
            }
          }

          .countdown-value {
            position: static;
            z-index: 0;
            grid-area: 1 / 1;
            width: clamp(28px, 77%, 100%);
            font-size: 10px;
          }

          .countdown-unit-label {
            position: absolute;
            right: 0;
            bottom: 2px;
            font-size: 10px;
          }

          .countdown-number {
            font-size: 16px;
          }
        }

        &[hidden],
        >[hidden] {
          display: none;
        }
      }

      & button:focus-visible {
        outline: 2px solid #fff;
        outline-offset: 4px;
      }

      .wealth-list {
        display: grid;
        margin: 0;
        list-style: none;
      }

      /* 米色區域共用連續底色，避免各區塊的小數像素交界露出橘色。 */
      .wealth-cream-area {
        display: flow-root;
        background: linear-gradient(to bottom, transparent calc(79.5 / 1921 * 100vw - 2px), #ffead7 0);
      }

      .wealth-carousel-arrow {
        display: grid;
        place-items: center;
        flex: 0 0 42px;
        width: 42px;
        height: 42px;
        padding: 0;
        border: 0;
        border-radius: 50%;
        background: #e8b356;
        color: #fff;
        cursor: pointer;

        &::before {
          content: "";
          width: 14px;
          height: 14px;
          border: solid currentColor;
          border-width: 0 1px 1px 0;
          transform: translateX(var(--carousel-arrow-icon-offset, 3px)) rotate(135deg);
        }

        &:is(.flow-next, .share-next)::before {
          transform: translateX(calc(-1 * var(--carousel-arrow-icon-offset, 3px))) rotate(-45deg);
        }

        &:focus-visible {
          outline-color: #da4e36;
        }

        @media (max-width: 39.99875em) {
          flex-basis: 34px;
          width: 34px;
          height: 34px;
        }
      }

      /* 儀式流程 */
      .wealth-flow-area.wealth-section {
        position: relative;
        isolation: isolate;
        width: 100%;
        padding: clamp(100px, 9.7vw, 186px) 0 clamp(100px, 10.4vw, 200px);
        color: #000;

        &::before {
          content: "";
          position: absolute;
          z-index: -1;
          top: 0;
          left: 0;
          width: 100%;
          aspect-ratio: 1921 / 79.5;
          background: #ffead7;
          -webkit-mask: url("images/wealth_deco.svg") center / 100% 100% no-repeat;
          mask: url("images/wealth_deco.svg") center / 100% 100% no-repeat;
          pointer-events: none;
        }

        .flow-logo {
          display: block;
          width: clamp(160px, 16.6vw, 318.6px);
          height: auto;
          margin: 0 auto clamp(100px, 10.4vw, 200px);
        }

        &>.head.has-backdrop {
          margin-bottom: clamp(60px, 5.7vw, 110px);
          color: #000;

          .head-en {
            transform: translate(-50%, -82%);
            color: var(--wealth-soft-heading-color);
            line-height: 1;
            text-align: center;
            text-transform: uppercase
          }
        }

        .flow-carousel-layout {
          --flow-picture-ratio: calc(16 / 9);
          --flow-caption-max-width: 366px;
          width: min(880px, 86%);
          margin: 0 auto;
        }

        .flow-carousel {
          .swiper-slide {
            height: auto;
          }

          .swiper-slide:first-child .card-text {
            text-align: start;
          }
        }

        .wealth-pic {
          --flow-frame-mask: url("images/wealth-flow-mask.svg");
          --flow-frame-border: url("images/wealth-flow-border-gold.svg");
          position: relative;
          aspect-ratio: var(--flow-picture-ratio);
          border: 0;
          background: #ffead7;
          -webkit-mask: var(--flow-frame-mask) center / 100% 100% no-repeat;
          mask: var(--flow-frame-mask) center / 100% 100% no-repeat;

          @media (width < 800px) {
            --flow-frame-mask: url("images/wealth-flow-mask-mobile.svg");
            --flow-frame-border: url("images/wealth-flow-border-mobile.svg");
          }

          &>img {
            object-fit: contain;
          }

          &::after {
            content: "";
            position: absolute;
            inset: 0;
            background: var(--flow-frame-border) center / 100% 100% no-repeat;
            pointer-events: none;
          }
        }

        .num {
          width: clamp(60px, 4.3vw, 82px);
          aspect-ratio: 1;
          margin: clamp(32px, 3.3vw, 64px) auto clamp(20px, 1.5vw, 28px);

          &>img {
            display: block;
            width: 100%;
            height: 100%;
          }
        }

        .card-text {
          width: 90%;
          max-width: var(--flow-caption-max-width);
          min-height: 3em;
          margin: 0 auto;
          color: #000;
          font-size: clamp(16px, 1.04vw, 20px);
          line-height: 1.5;
          letter-spacing: .05em;
          text-align: center;
        }

        .flow-controls {
          display: flex;
          align-items: center;
          justify-content: space-between;
          gap: 16px;
          margin-top: clamp(28px, 2.2vw, 42px);
        }

        @media (min-width: 800px) {
          .flow-carousel-layout {
            /* 1920px 圖稿的圖片寬 790px，箭頭外緣相距 790 + 2 × (41 + 52) = 976px。 */
            --flow-unit: calc(min(1920px, 100vw) / 1920);
            --flow-arrow-size: calc(41 * var(--flow-unit));
            --flow-arrow-gap: calc(52 * var(--flow-unit));
            position: relative;
            container-type: inline-size;
            width: calc(790 * var(--flow-unit));
          }

          .flow-carousel {
            /* 接近 800px 時延伸輪播容器，讓說明欄維持最大寬度。 */
            margin-inline: min(0px, calc((100% - var(--flow-caption-max-width)) / 2));
          }

          .wealth-pic {
            width: min(100%, 100cqw);
            margin-inline: auto;
          }

          .card-text {
            width: 100%;
            font-size: 18px;
          }

          .flow-controls {
            justify-content: center;

            .wealth-carousel-arrow {
              --carousel-arrow-icon-offset: calc(3 * var(--flow-unit));
              position: absolute;
              top: 0;
              margin-top: calc(50% / var(--flow-picture-ratio));
              width: var(--flow-arrow-size);
              height: var(--flow-arrow-size);
              transform: translateY(-50%);

              &::before {
                width: calc(14 * var(--flow-unit));
                height: calc(14 * var(--flow-unit));
              }
            }

            .flow-prev {
              right: calc(100% + var(--flow-arrow-gap));
            }

            .flow-next {
              left: calc(100% + var(--flow-arrow-gap));
            }
          }
        }

        .swiper-pagination {
          position: static;
          display: flex;
          flex-wrap: wrap;
          justify-content: center;
          gap: clamp(8px, .7vw, 14px);
          width: auto;

          .swiper-pagination-bullet {
            width: 10px;
            height: 10px;
            margin: 0;
            border: 1px solid #e8b356;
            background: transparent;
            opacity: 1;

            &.swiper-pagination-bullet-active {
              background: #e8b356;
            }
          }
        }

        @media (max-width: 39.99875em) {
          padding-top: 60px;
          padding-bottom: 64px;

          .flow-logo {
            margin-bottom: 56px;
          }

          &>.head.has-backdrop {
            font-size: 24px;
            letter-spacing: .12em;
            text-indent: .12em;
          }

          .card-text {
            min-height: 6em;
          }
        }
      }

      /* 財庫紅包使用指南 */
      .wealth-envelope-area.wealth-section {
        width: 100%;
        background: #ffead7;
        padding-inline: clamp(24px, 2.8vw, 54px);
        color: #000;

        &>.head.has-backdrop {
          margin-bottom: clamp(64px, 5.4vw, 103px);
          color: #000;

          .head-en {
            transform: translate(-50%, -90%);
            color: var(--wealth-soft-heading-color);
            line-height: 1;
          }
        }

        .wealth-list {
          grid-template-columns: repeat(3, minmax(0, 1fr));
          gap: 16px;
        }

        .wealth-pic {
          position: relative;
          aspect-ratio: 596 / 347;
          border: 0;
          background: #ffead7;
          -webkit-mask: url("images/cd-top-mask.svg") center / 100% 100% no-repeat;
          mask: url("images/cd-top-mask.svg") center / 100% 100% no-repeat;

          &::after {
            content: "";
            position: absolute;
            inset: 0;
            background: url("images/wealth-flow-border.svg") center / 100% 100% no-repeat;
            pointer-events: none;
          }
        }

        .guide-content {
          display: flex;
          align-items: center;
          gap: clamp(16px, 1.35vw, 26px);
          width: 100%;
          max-width: 480px;
          padding-inline: clamp(12px, 1.5vw, 24px);
          margin: clamp(24px, 2.9vw, 56px) auto 0;
          text-align: start;
        }

        .num {
          display: block;
          flex: 0 0 clamp(60px, 4.3vw, 82px);
          width: clamp(60px, 4.3vw, 82px);
          height: auto;
          aspect-ratio: 1;
        }

        .card-text {
          flex: 1;
          min-width: 0;
          margin: 0;
          font-size: clamp(16px, 1.25vw, 24px);
          line-height: 1.6;
          letter-spacing: 1px;
        }

        @media (max-width: 63.99875em) {
          padding-inline: 0;

          .wealth-list {
            width: min(596px, 86%);
            margin: 0 auto;
            grid-template-columns: minmax(0, 1fr);
            gap: 56px;
          }
        }
      }

      .wealth-pic {
        display: grid;
        place-items: center;
        aspect-ratio: 4 / 3;
        border: 1px solid #efbc68;
        background: rgb(83 16 16 / 22%);
        overflow: hidden;

        &>img {
          display: block;
          width: 100%;
          height: 100%;
          min-height: 0;
          object-fit: cover;
        }
      }

      /* 借庫套組：桌機左文右圖與手機輪播 */
      .wealth-bag-area.wealth-section {
        --fortune-fade: clamp(60px, 9vw, 140px);
        position: relative;
        isolation: isolate;
        width: 100%;
        padding-top: calc(clamp(120px, 17.9vw, 344px) + 76px);

        &::before {
          content: "";
          position: absolute;
          z-index: -1;
          inset: 0;
          background: url("images/wealth_o_bg.svg") center top / 100% auto no-repeat;
          -webkit-mask-image: linear-gradient(to bottom, #000 calc(100% - var(--fortune-fade)), transparent);
          mask-image: linear-gradient(to bottom, #000 calc(100% - var(--fortune-fade)), transparent);
          pointer-events: none;
        }

        &>.head.has-backdrop {
          color: #f6e2aa;
          margin-bottom: clamp(72px, 4.7vw, 90px);

          .head-en {
            /* width: 56%; */
            transform: translate(-50%, -78%);
            line-height: .9;
            white-space: nowrap;

            @media (min-width: 23.4375em) and (max-width: 39.99875em) {
              font-size: clamp(20px, 5.8vw, 32px);
            }

            @media (max-width: 23.37375em) {
              font-size: 5.6vw;
            }
          }

          .head-ch,
          .subhead {
            position: relative;
            top: 4px;
          }

          .subhead {
            margin-top: clamp(12px, 1.04vw, 20px);
            font-size: inherit;
            font-weight: inherit;
            line-height: 1;
            letter-spacing: inherit;
            text-indent: inherit;
          }
        }

        .giftmoneyWrap {
          padding: 0;

          &::after {
            content: none;
          }
        }

        .fortune-stage {
          position: relative;
          aspect-ratio: 1180 / 754;
        }

        .fortune-object {
          position: absolute;
          padding: 0;
          background: transparent;
          cursor: pointer;

          &>img {
            display: block;
            width: 100%;
            height: auto;
          }

          &[data-i="0"] {
            z-index: 1;
            top: 0;
            left: 0;
            width: calc(912 / 1180 * 100%);
            pointer-events: none;
          }

          &[data-i="1"] {
            z-index: 3;
            top: calc(420 / 754 * 100%);
            left: calc(296 / 1180 * 100%);
            width: calc(146 / 1180 * 100%);
          }

          &[data-i="2"] {
            z-index: 4;
            top: calc(232 / 754 * 100%);
            left: calc(520 / 1180 * 100%);
            width: calc(296 / 1180 * 100%);
          }

          &[data-i="3"] {
            z-index: 2;
            top: calc(74 / 754 * 100%);
            left: calc(827 / 1180 * 100%);
            width: calc(353 / 1180 * 100%);
          }
        }

        .giftmoneyList {
          display: grid;
          grid-template-columns: repeat(3, minmax(0, 1fr));
          grid-template-rows: auto auto;
          justify-content: center;
          gap: 24px 20px;
          margin: 24px 0 0;

          li {
            display: grid;
            grid-row: 1 / span 2;
            grid-template-columns: minmax(0, 1fr);
            grid-template-rows: subgrid;
            align-items: start;
            margin: 0;
            opacity: 1;

            &.current .title {
              color: #fc462d;
              transform: none;
            }
          }

          button {
            display: block;
            width: 100%;
            padding: 0;
            color: inherit;
            cursor: pointer;

            .title {
              margin: 0 auto;
            }
          }

          .title {
            display: block;
            font-size: clamp(26px, 2.2vw, 40px);
            color: #f6e2aa;
          }

          .content {
            height: clamp(180px, 14vw, 260px);
            margin: 0 auto;
            opacity: 0;
            visibility: hidden;
            font-size: clamp(13px, 1.05vw, 18px);
            text-align: start;
            transition: opacity .3s, visibility 0s .3s;
          }

          li.current>.content {
            opacity: 1;
            visibility: visible;
            transition-delay: 0s;
          }
        }

        @media (min-width: 64em) and (hover: hover) and (prefers-reduced-motion: no-preference) {
          button.fortune-object:hover > img,
          .giftmoneyWrap:has(.giftmoneyList li[data-i="1"]:hover) button.fortune-object[data-i="1"] > img,
          .giftmoneyWrap:has(.giftmoneyList li[data-i="2"]:hover) button.fortune-object[data-i="2"] > img,
          .giftmoneyWrap:has(.giftmoneyList li[data-i="3"]:hover) button.fortune-object[data-i="3"] > img {
            animation: wealth-fortune-hover 420ms ease-in-out;
          }
        }

        @media (min-width: 64em) {
          padding: calc(clamp(140px, 11vw, 212px) + 76px) 0 calc(clamp(100px, 8vw, 154px) - 40px);

          &>.head.has-backdrop {
            margin-bottom: clamp(72px, 5.4vw, 104px);
            font-size: clamp(30px, 2.5vw, 48px);

            .head-en {
              font-size: clamp(56px, 5vw, 96px);
            }
          }

          .giftmoneyWrap {
            display: grid;
            grid-template-columns: 28fr 68fr;
            align-items: start;
            gap: 4%;
            width: min(1560px, 82%);
            margin: 0 4% 0 auto;
          }

          .fortune-carousel {
            grid-column: 2;
            grid-row: 1;
            width: 90%;
            overflow: visible;

            > .swiper-wrapper,
            > .fortune-controls {
              display: none;
            }
          }

          .giftmoneyList {
            grid-column: 1;
            grid-row: 1;

            button .title {
              margin: 0 0 0 auto;
            }

            .content {
              justify-self: end;
              margin: 0;
            }

            button:focus-visible {
              outline: 2px solid #fc462d;
              outline-offset: 6px;
            }
          }
        }

        @media (max-width: 63.99875em) {
          --fortune-fade: 200px;
          padding-bottom: 160px;

          .giftmoneyWrap {
            width: 83%;
            margin-inline: auto;
          }

          .giftmoneyList {
            display: none;
          }

          .fortune-carousel {
            .fortune-stage {
              margin: 15px 6px 0;
            }

            .title {
              margin: 30px 0 20px;
              color: #f6e2aa;
              font-size: 26px;
              font-weight: 600;
              line-height: 1;
              letter-spacing: 2px;

              .fortune-slide-trigger {
                padding: 0;
                color: inherit;
                font: inherit;
                letter-spacing: inherit;
                vertical-align: top;
              }

              i {
                font-family: "Syne", sans-serif;
                margin: 14px 0;
              }
            }

            .content {
              margin: 0;
              color: #000;
              font-size: 16px;
              line-height: 1.2;
              letter-spacing: normal;
              text-align: center;
            }
          }

          .fortune-controls {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 28px;
            margin-top: 28px;

            button {
              flex-shrink: 0;
              display: flex;
              align-items: center;
              justify-content: center;
              width: 54px;
              height: 44px;
              padding: 0;
              cursor: pointer;

              &>img {
                width: auto;
              }
            }

            .swiper-pagination {
              position: static;
              width: auto;
              margin-top: 0;
              text-align: center;
            }

            .swiper-pagination-bullet {
              opacity: 1;
              background: #fff;

              &.swiper-pagination-bullet-active {
                background: #fc462d;
              }
            }
          }

          @media (prefers-reduced-motion: no-preference) {
            button.fortune-object > img.is-tapped {
              animation: wealth-fortune-hover 420ms ease-in-out;
            }
          }
        }

        @media (max-width: 39.99875em) {
          padding-top: 120px;
          padding-bottom: 100px;

          &>.head.has-backdrop {
            margin-bottom: 40px;
          }
        }

        @media (prefers-reduced-motion: reduce) {

          .giftmoneyList .title {
            transition: none;
          }
        }
      }

      /* 花絮與信徒分享 */
      .wealth-gallery-area.wealth-section,
      .wealth-share-area.wealth-section {
        width: 100%;
        padding-inline: max(5%, calc((100% - 1120px) / 2));
        background: #ffead7;
        color: #302725;

        &>.head.has-backdrop .head-en {
          color: var(--wealth-soft-heading-color);
        }

        button:focus-visible {
          outline-color: #a32220;
        }
      }

      .wealth-gallery-area.wealth-section {
        padding-inline: max(5%, calc((100% - 1400px) / 2));
      }

      .wealth-gallery-menu {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 8px;
        margin-bottom: 16px;

        .wealth-gallery-btn {
          opacity: .8;

          &:active,
          &[aria-pressed="true"] {
            opacity: 1;
          }
        }
      }

      .wealth-gallery-types {
        gap: 0;
        margin-bottom: 24px;
        border-bottom: 1px solid #efbc68;

        .wealth-gallery-btn {
          border: 0;
          background: transparent;
          color: #302725;
          font-size: 18px;
          font-weight: 700;
          letter-spacing: .08em;

          &:active,
          &[aria-pressed="true"] {
            background: transparent;
            color: #a32220;
          }

          &[aria-pressed="true"] {
            box-shadow: inset 0 -2px currentColor;
          }
        }
      }

      .wealth-gallery-year-picker {
        --year-row-height: 44px;
        display: grid;
        grid-template-columns: var(--year-row-height) minmax(0, 438px) var(--year-row-height);
        justify-content: center;
        align-items: center;
        gap: 12px;
        margin-bottom: 24px;

        @media (max-width: 39.99875em) {
          grid-template-columns: var(--year-row-height) minmax(0, 146px) var(--year-row-height);
          justify-content: space-between;
        }
      }

      .wealth-gallery-year-arrow {
        display: grid;
        place-items: center;
        width: var(--year-row-height);
        height: var(--year-row-height);
        padding: 0;
        border: 0;
        background: transparent;
        cursor: pointer;

        img {
          height: 80%;
          width: auto;
        }

        &.is-prev img {
          transform: scaleX(-1);
        }

        &[aria-disabled="true"] {
          opacity: .5;
          cursor: default;
        }

        @media (max-width: 39.99875em) {
          justify-items: end;

          &.is-prev {
            justify-items: start;
          }

          img {
            height: 36px;
          }
        }
      }

      .wealth-gallery-years {
        width: 100%;
        user-select: none;

        .wealth-gallery-btn {
          position: relative;
          isolation: isolate;
          width: 100%;
          height: var(--year-row-height);
          padding-block: 0;
          border: 0;
          background: transparent;
          color: #302725;
          font-size: 20px;
          font-weight: 700;
          letter-spacing: .08em;
          transition: color .3s;

          &:focus-visible {
            outline: 2px solid #691717;
            outline-offset: -4px;
          }

          & svg {
            display: block;
            position: absolute;
            inset: 0;
            z-index: -1;
            width: 100%;
            height: 100%;
            pointer-events: none;
          }

          .frame {
            fill: transparent;
            transition: fill .3s;
          }

          .trim {
            fill: none;
            stroke: #691717;
            stroke-width: 2px;
            transition: stroke .3s;
          }
        }

        .wealth-gallery-btn[aria-pressed="true"] .trim {
          stroke: #fff;
        }

        .wealth-gallery-btn[aria-pressed="true"] {
          color: #fff;
        }

        .wealth-gallery-btn[aria-pressed="true"] .frame {
          fill: #a32220;
        }
      }

      .wealth-section>.head.has-backdrop,
      :where(.wealth-faq-area)>.head {
        position: relative;
        isolation: isolate;

        .head-en {
          position: absolute;
          z-index: -1;
          top: 0;
          left: 50%;
          transform: translate(-50%, -75%);
          color: rgb(255 255 255 / 20%);
          font-family: "Syne", sans-serif;
          font-size: clamp(16px, 4.79167vw, 92px);
          font-weight: 800;
          line-height: 1;
          letter-spacing: .015em;
          text-indent: 0;
          white-space: nowrap;
          pointer-events: none;

          @media (max-width: 63.99875em) {
            transform: translate(-50%, -90%);
          }

          @media (max-width: 39.99875em) {
            font-size: clamp(24px, 7vw, 40px);
          }
        }
      }

      .wealth-share-area {
        .share-carousel {
          display: grid;
          grid-template-columns: minmax(0, 1fr);
        }

        .swiper {
          grid-area: 1 / 1;
          width: 100%;
        }

        .share-embed {
          display: flow-root;
          overflow: clip;
          border-radius: 14px;
          text-align: center;

          &.is-prepainting {
            opacity: .01;
            transform: translateX(var(--share-prepaint-offset));
          }
        }

        .share-embed .instagram-media {
          display: block;
          width: 100% !important;
          min-width: 0 !important;
          margin: 0 auto !important;
          border: 0 !important;
          box-shadow: none !important;
        }

        .share-embed iframe.instagram-media {
          /* 裁掉帳號標頭，以及含「查看更多」的底部區域。 */
          margin-block: -54px -156px !important;
        }

        .share-controls {
          display: contents;
        }

        .share-controls[hidden] {
          display: none;
        }

        .share-prev,
        .share-next {
          grid-area: 1 / 1;
          align-self: center;
          position: relative;
          z-index: 2;
          transition: opacity .2s ease;

          &:hover {
            opacity: .75;
          }
        }

        .share-prev {
          justify-self: start;
          transform: translateX(calc(4px - 5vw));
        }

        .share-next {
          justify-self: end;
          transform: translateX(calc(5vw - 4px));
        }

        @media (min-width: 64em) {
          .share-carousel {
            margin-inline: max(0px, calc(59px - 5vw));
          }

          .share-prev {
            transform: translateX(calc(-100% - 16px));
          }

          .share-next {
            transform: translateX(calc(100% + 16px));
          }
        }

        .share-pagination {
          grid-area: 2 / 1;
          justify-self: center;
          position: static;
          width: auto;
          margin-top: 24px;
        }

        @media (max-width: 39.99875em) {
          .share-prev,
          .share-next {
            grid-area: 2 / 1;
            margin-top: 24px;
            transform: none;
          }

          .share-pagination {
            align-self: center;
          }
        }
      }

      .wealth-share-area .share-carousel,
      .wealth-gallery-area>.swiper-initialized {
        --swiper-pagination-color: #a32220;
        --swiper-pagination-bullet-inactive-color: #ca954a;
        --swiper-pagination-bullet-inactive-opacity: .55;
      }

      .wealth-gallery-area>.swiper-initialized {
        padding-bottom: 52px;
      }

      .wealth-gallery-area .galleryList {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 32px clamp(12px, 2vw, 27px);

        @media (max-width: 39.99875em) {
          grid-template-columns: repeat(2, minmax(0, 1fr));
          row-gap: 24px;
        }
      }

      .wealth-gallery-area .wealth-pic {
        border: 0;
      }

      .wealth-gallery-photo {
        display: block;
        width: 100%;
        cursor: zoom-in;
        padding: 0;
        color: inherit;
        text-align: start;

        &:focus-visible {
          outline-offset: 4px;
        }

        @media (hover: hover) and (prefers-reduced-motion: no-preference) {
          .wealth-pic > img {
            transition: transform .3s ease-out;
          }

          &:hover .wealth-pic > img {
            transform: scale(1.04);
          }
        }
      }

      .wealth-gallery-caption {
        display: block;
        margin-top: 10px;
        padding-top: 12px;
        border-top: 2px solid #efbc68;
      }

      .wealth-gallery-title {
        display: block;
        font-size: clamp(16px, 1.6vw, 23px);
        font-weight: 700;
        line-height: 1.4;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;

        @media (max-width: 39.99875em) {
          font-size: clamp(12px, 3.65vw, 16px);
        }
      }

      .wealth-gallery-lightbox {
        position: fixed;
        inset: 0;
        width: 100%;
        height: 100%;
        max-width: none;
        max-height: none;
        margin: 0;
        padding: 0;
        border: 0;
        background: transparent;
        color: #fff;

        &::backdrop {
          background: transparent;
        }

        .lightbox-content {
          position: absolute;
          inset: 0;
          display: grid;
          grid-template-columns: 44px minmax(0, 1fr) 44px;
          grid-template-rows: minmax(0, 1fr);
          align-items: center;
          gap: clamp(4px, 2vw, 24px);
          padding: 60px clamp(8px, 3vw, 48px);
          background: rgb(0 0 0 / 85%);
          overscroll-behavior: contain;

          @media (max-width: 39.99875em) {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            grid-template-rows: minmax(0, 1fr) auto;
            gap: 12px;
            padding-bottom: calc(28px + env(safe-area-inset-bottom));

            .lightbox-swiper {
              grid-area: 1 / 1 / 2 / -1;
            }

            .lightbox-arrow {
              grid-row: 2;
            }

            .lightbox-arrow[aria-label="上一張"] {
              grid-column: 1;
              justify-self: end;
            }

            .lightbox-arrow[aria-label="下一張"] {
              grid-column: 2;
              justify-self: start;
            }
          }
        }

        .lightbox-swiper {
          width: 100%;
          height: 100%;
          min-width: 0;
          min-height: 0;
        }

        .lightbox-picture {
          display: block;
          width: 100%;
          height: 100%;
          min-height: 0;
          object-fit: contain;
        }

        button {
          width: 44px;
          height: 44px;
          border-radius: 50%;
          background: rgb(255 255 255 / 15%);
          color: #fff;
          font-size: 28px;
          cursor: pointer;

          &:hover {
            background: rgb(255 255 255 / 30%);
          }
        }

        .lightbox-close {
          position: absolute;
          top: 12px;
          right: clamp(8px, 3vw, 48px);
        }

        .lightbox-arrow {
          background: #e8b356;
          opacity: 1;
          transition: opacity .2s;

          &:hover {
            background: #e8b356;
            opacity: .8;
          }

          img {
            display: block;
            width: 100%;
            height: 100%;
          }
        }
      }

      &:has(.wealth-gallery-lightbox[open]) {
        overscroll-behavior: contain;
      }

      /* 儀式意義對照 */
      .wealth-compare-area {
        width: 100%;
        padding: clamp(48px, 5vw, 96px) 0 clamp(100px, 10vw, 192px);
        margin: 0;

        &>.head {
          margin-bottom: clamp(64px, 7vw, 134px);

          &.has-backdrop .head-en {
            width: min(1120px, 90%);
            transform: translate(-50%, -75%);
            line-height: .85;
            white-space: normal;
          }
        }

        @media (max-width: 39.99875em) {
          &>.head.has-backdrop .head-en {
            font-size: clamp(20px, 5.8vw, 32px);
          }

          .qaList {
            width: 86%;
            padding: 0;
          }
        }

        .qaList>li {
          padding: clamp(36px, 4vw, 76px) 0 0;
          border: 0;
          cursor: auto;

          &:first-child {
            padding-top: 0;
          }
        }

        .compare-heading {
          position: relative;
          padding-bottom: clamp(36px, 3.5vw, 66px);
          border-bottom: 1px solid rgb(232 179 86 / 65%);
        }

        .qaList .title {
          font-size: clamp(22px, 2.1vw, 40px);
          min-height: 44px;
          line-height: 1.6;

          @media (max-width: 39.99875em) {
            font-size: 20px;
            letter-spacing: 2px;
            text-wrap: balance;
          }
        }

        .qaList .compare-heading>button.arrow[aria-expanded] {
          display: grid;
          place-items: center;
          min-width: 44px;
          min-height: 44px;
          padding: 0;
          border: 0;
          border-radius: 50%;
          background: transparent;

          .cls-1 {
            fill: #fff;
            stroke: #e8b356;
          }

          .cls-2 {
            stroke: #e8b356;
            stroke-width: 2;
          }

          &[aria-expanded="true"] .cls-1 {
            fill: #e8b356;
          }

          &[aria-expanded="true"] .cls-2 {
            stroke: #fff;
          }
        }

        .qaList .answer {
          font-size: clamp(16px, 1.35vw, 26px);
          font-weight: 500;
          line-height: 1.8;

          .answer-content>div.answer-text {
            padding-top: clamp(48px, 4vw, 76px);
            letter-spacing: .16em;
            text-align: center;
          }

          .compare-picture {
            width: 53.3%;
            margin: clamp(40px, 4vw, 76px) auto 0;

            &>img {
              display: block;
              width: 100%;
              height: auto;
            }

            &.is-square {
              width: 49%;

              &>img {
                aspect-ratio: 1;
                object-fit: cover;
              }
            }
          }

          .compare-picture.is-closeup {
            aspect-ratio: 1.09;
            overflow: hidden;

            &>img {
              height: 100%;
              object-fit: cover;
              transform: scale(1.5);
              transform-origin: center bottom;
            }
          }

          @media (max-width: 39.99875em) {
            .answer-content>div.answer-text {
              padding-inline: 12px;
              letter-spacing: 2px;
            }

            .compare-picture,
            .compare-picture.is-square {
              width: 80%;
            }
          }
        }

        .qaList .is-open .compare-heading {
          border-bottom-color: #e8b356;
        }
      }

      /* FAQ 區塊與共用問答展開狀態 */
      .wealthWrap {
        &>.wealth-cream-area>.c-qa-area {
          background: #ffead7;
          color: #302725;

          &>.head .head-en {
            color: var(--wealth-soft-heading-color);
          }

          .qaList .title,
          .qaList .answer {
            color: #302725;
          }

          button:focus-visible {
            outline-color: #a32220;
          }
        }

        &>.wealth-cream-area>.c-qa-area.wealth-faq-area {
          margin: 0 auto;
          padding-top: clamp(12px, 1.5vw, 24px);

          &>.head {
            margin-bottom: clamp(60px, 5vw, 76px);

            .head-ch {
              position: relative;
              margin: 0;
              font-size: 50px;
              font-weight: 700;
              line-height: 1;
              letter-spacing: .24em;
              text-indent: .24em;
            }

            @media (max-width: 63.99875em) {
              margin-bottom: 48px;
              padding-bottom: 0;

              .head-ch {
                font-size: 24px;
              }
            }
          }

          @media (max-width: 63.99875em) {
            padding-top: var(--wealth-section-padding-top);

            .qaList {
              padding-bottom: 80px;

              .title {
                font-size: 21px;
              }

              >li:first-child {
                padding-top: 0;
              }

              .arrow img {
                width: 41.87px;
                transition: transform .3s ease;
              }

              .is-open .arrow img {
                transform: rotate(180deg);
              }
            }
          }
        }

        .c-qa-area {
          .qaList {
            .answer {
              display: grid;
              grid-template-rows: 0fr;
              margin-top: 0;
              visibility: hidden;
              transition: grid-template-rows .3s ease, visibility 0s .3s;

              .answer-content {
                min-height: 0;
                overflow: hidden;
              }

              .answer-text {
                padding-top: 30px;
              }
            }

            .is-open {
              &>.answer {
                grid-template-rows: 1fr;
                visibility: visible;
                transition-delay: 0s;
              }
            }
          }
        }

      }

      .qaList {
        & button.title {
          display: block;
          width: 100%;
          cursor: pointer;
        }

        .answer {

          & div.answer-text {
            letter-spacing: 2.5px;
          }
        }
      }

      @media (max-width: 39.99875em) {

        .wealth-story-area.wealth-section>.head.has-backdrop {
          margin-bottom: 20px;
        }

        .wealth-envelope-area.wealth-section {
          padding-top: 32px;
        }

        .wealth-area-1 {
          --wealth-mobile-scene-scale: 1.3;
          margin-bottom: 0;
          padding-top: 24px;
          overflow-x: clip;

          &>.title {
            margin-top: calc(48 / 3.75 * 1vw);
          }

          .cloud-container {
            width: calc(100% * var(--wealth-mobile-scene-scale));
            margin-inline: calc((100% - 100% * var(--wealth-mobile-scene-scale)) / 2);
          }
        }
      }

      .wealth-area-1 .cloud-container .bg-area .three {
        /* 裁去前景雲圖與頁面同色的尾部。 */
        aspect-ratio: 12 / 5;
        overflow: clip;

        @media (max-width: 39.99875em) {
          aspect-ratio: 8 / 3;
        }

        &>img {
          position: absolute;
          top: 0;
          left: 0;
        }
      }

      @media screen and (min-width: 64.0625em) {
        .wealth-area-1 {
          /* 以原版桌機構圖為基準，圖層尺寸與重疊距離一起縮放。 */
          --wealth-scene-unit: min(1px, calc(100vw / 1920));

          .title {
            margin-bottom: calc(-400 * var(--wealth-scene-unit));

            &>img {
              width: calc(909 * var(--wealth-scene-unit));
            }
          }

          .shine {
            margin-bottom: calc(-1200 * var(--wealth-scene-unit));

            &>img {
              width: calc(1610 * var(--wealth-scene-unit));
            }
          }

          .sun>img {
            width: calc(1050 * var(--wealth-scene-unit));
          }

          .cloud-container {
            margin-top: calc(-300 * var(--wealth-scene-unit));

            .bg-area {
              .one {
                margin-bottom: calc(-800 * var(--wealth-scene-unit));
              }

              .two {
                margin-bottom: calc(-700 * var(--wealth-scene-unit));
              }

              .red-envelope {
                width: calc(556 * var(--wealth-scene-unit));
                margin-bottom: calc(-1020 * var(--wealth-scene-unit));

                .close {
                  top: calc(200 * var(--wealth-scene-unit));
                  width: calc(550 * var(--wealth-scene-unit));
                }

                .opened {
                  .money-1 {
                    top: calc(-376 * var(--wealth-scene-unit));
                    width: calc(455 * var(--wealth-scene-unit));
                  }

                  .money-2 {
                    top: calc(-405 * var(--wealth-scene-unit));
                    width: calc(714 * var(--wealth-scene-unit));
                  }

                  .money-3 {
                    top: calc(-405 * var(--wealth-scene-unit));
                    width: calc(693 * var(--wealth-scene-unit));
                  }
                }
              }

            }
          }
        }

      }

      @media (prefers-reduced-motion: reduce) {
        .wealthWrap {
          .c-qa-area {

            .qaList .answer,
            .qaList .arrow img {
              transition: none;
            }
          }
        }
      }
    }
    @keyframes wealth-fortune-hover {
      0%, 100% {
        transform: none;
      }

      24% {
        transform: translate(-3px, -5px) rotate(-3deg);
      }

      48% {
        transform: translate(3px, -8px) rotate(2deg);
      }

      74% {
        transform: translate(-1px, -3px) rotate(-1deg);
      }
    }
  </style>
</head>

<body>
  <?php
  $pagePreloadId = 'wealth-preload';
  include 'topmenu.php';
  unset($pagePreloadId);
  ?>

  <div id="wealth-wrap" class="programOutWrap onePageWealthWrap">
    <div class="bannerWrap wealth-banner">
      <div class="banner">
        <video data-src="images/wealth_mp4/wealth-banner-v2.webm" data-mobile-src="images/wealth_mp4/wealth-banner-mobile.mp4" data-poster="images/wealth-banner-poster.webp" data-mobile-poster="images/wealth-banner-poster-mobile.webp" preload="auto" loop muted playsinline aria-label="廣天宮財神神像">
          <img src="images/wealth-banner-poster.webp" alt="廣天宮財神神像" width="1920" height="1080" loading="lazy">
        </video>
      </div>
      <div class="title-container" data-logo-pending>
        <img src="images/wealth-banner-logo-still.webp" alt="財神借庫，道教第一盛事" width="960" height="490">
      </div>
    </div>

    <script>
      (function() {
        const preload = document.getElementById("wealth-preload")
        const banner = document.querySelector(".wealth-banner")
        const title = banner.querySelector(".title-container")
        const image = title.querySelector("img")
        const video = banner.querySelector("video")
        const mobileBackground = window.matchMedia("(max-width: 39.99875em) and (orientation: portrait)")
        const statueCutTime = 2.5
        let releaseLogo
        const logoStart = new Promise(resolve => { releaseLogo = resolve })
        let frameRequest
        let inView = false

        // poster 取自各影片的第一幀，開播時畫面不跳動；由腳本指定以免手機多載一張桌機圖。
        syncBannerPoster()
        mobileBackground.addEventListener("change", syncBannerPoster)

        function syncBannerPoster() {
          video.poster = mobileBackground.matches ? video.dataset.mobilePoster : video.dataset.poster
        }

        wealthLogoReady.then(async motion => {
          // Logo 素材優先載入，等背景影片切過神像畫面才顯示。
          video.addEventListener("error", releaseLogo, { once: true })
          if (video.requestVideoFrameCallback) {
            frameRequest = video.requestVideoFrameCallback(checkBannerFrame)
          } else {
            video.addEventListener("timeupdate", checkBannerTime)
          }
          new IntersectionObserver(entries => {
            inView = entries[entries.length - 1].isIntersecting
            syncBannerVideo()
          }).observe(video)
          document.addEventListener("visibilitychange", syncBannerVideo)
          mobileBackground.addEventListener("change", syncBannerVideo)
          wealthReducedMotion.addEventListener("change", syncBannerVideo)
          if (wealthConnection) wealthConnection.addEventListener("change", syncBannerVideo)
          if (!canWealthAutoplayVideo()) releaseLogo()

          if (!wealthReducedMotion.matches) {
            await preload.animate([{ opacity: 1 }, { opacity: 0 }], {
              duration: 500,
              fill: "forwards"
            }).finished
          }
          preload.hidden = true
          await logoStart
          video.removeEventListener("error", releaseLogo)
          video.removeEventListener("timeupdate", checkBannerTime)
          if (frameRequest !== undefined) video.cancelVideoFrameCallback(frameRequest)

          if (!wealthReducedMotion.matches && motion instanceof HTMLCanvasElement) {
            const canvas = motion
            canvas.setAttribute("role", "img")
            canvas.setAttribute("aria-label", image.alt)
            // 背景分頁可能回收 WebGL，畫面遺失時改顯示靜態標誌。
            canvas.addEventListener("webglcontextlost", () => {
              if (canvas.isConnected) title.replaceChildren(image)
            })
            title.replaceChildren(canvas)
            try {
              title.removeAttribute("data-logo-pending")
              await canvas.playLogo()
              if (!canvas.logoVideo) {
                // 逐格畫布只有 480px 寬，播畢後換成同構圖的高解析靜態標誌。
                await image.decode().catch(() => {})
                if (canvas.isConnected) title.replaceChildren(image)
              }
            } catch {
              title.replaceChildren(image)
              motion = await prepareWealthLogo(false, false)
            }
          }

          if (!wealthReducedMotion.matches && motion instanceof HTMLVideoElement) {
            motion.setAttribute("aria-label", image.alt)
            title.replaceChildren(motion)
            try {
              await motion.play()
            } catch {
              title.replaceChildren(image)
              motion = motion.getAttribute("src") === wealthDesktopLogoUrl ? null : await prepareWealthLogo(true)
            }
          }

          if (!wealthReducedMotion.matches && motion instanceof HTMLImageElement) {
            motion.alt = image.alt
            motion.width = image.width
            motion.height = image.height
            title.replaceChildren(motion)
          }
          title.removeAttribute("data-logo-pending")
        })

        wealthReducedMotion.addEventListener("change", () => {
          if (!wealthReducedMotion.matches) return
          title.querySelector("video")?.pause()
          title.querySelector("canvas")?.logoVideo?.pause()
          title.replaceChildren(image)
        })

        function checkBannerFrame(_, { mediaTime }) {
          if (mediaTime >= statueCutTime && video.currentTime >= statueCutTime) {
            frameRequest = undefined
            releaseLogo()
            return
          }
          frameRequest = video.requestVideoFrameCallback(checkBannerFrame)
        }

        function checkBannerTime() {
          if (video.currentTime >= statueCutTime) releaseLogo()
        }

        function syncBannerVideo() {
          if (!canWealthAutoplayVideo()) {
            video.pause()
            releaseLogo()
            return
          }
          if (!inView || document.hidden) {
            video.pause()
            return
          }
          const source = mobileBackground.matches ? video.dataset.mobileSrc : video.dataset.src
          if (video.getAttribute("src") !== source) video.src = source
          video.play().catch(error => {
            if (error.name !== "AbortError" && video.getAttribute("src") === source) releaseLogo()
          })
        }
      })()
    </script>

    <section class="wealthWrap">
      <div class="wealth-page-share share-container" inert>
        <div class="share-area">
          <div class="text" aria-hidden="true"><span class="share-label"></span></div>
          <nav class="shareList" aria-label="分享此頁">
            <button type="button" class="share-copy" aria-label="複製連結"><img src="images/cd-copy.svg" alt=""></button>
            <a class="share-facebook" target="_blank" rel="noopener noreferrer" aria-label="分享到 Facebook"><img src="images/cd-fb.svg" alt=""></a>
            <a class="share-line" target="_blank" rel="noopener noreferrer" aria-label="分享到 LINE"><img src="images/cd-line.svg" alt=""></a>
          </nav>
          <a class="share-video" href="guangtian_media.php" aria-label="前往廣天宮影音專區">
            <h2 class="share-video-title" aria-label="影音專區">
              <span aria-hidden="true">影</span><span aria-hidden="true">音</span><span aria-hidden="true">專</span><span aria-hidden="true">區</span>
            </h2>
            <div class="share-video-frame">
              <div class="share-video-content">
                <video data-src="images/wealth_mp4/wealth-share-borrowing-portrait.webm" autoplay muted loop playsinline aria-label="財神借庫影片"></video>
              </div>
            </div>
          </a>
          <div class="share-copy-status" role="status"></div>
        </div>
        <button type="button" class="share-top" aria-label="TOP，返回儀式介紹">
          <span class="share-top-label" aria-hidden="true"><span>T</span><span>O</span><span>P</span></span>
          <svg width="41" height="41" viewBox="0 0 41 41" aria-hidden="true" focusable="false">
            <circle cx="20.5" cy="20.5" r="20.5" fill="#fff" />
            <path d="m8.5 24 10-10 2 1 2-1 10 10" fill="none" stroke="#ec6531" stroke-width="1.75" />
          </svg>
        </button>
      </div>

      <div class="wealth-countdown-trigger" aria-hidden="true"></div>
      <aside class="wealth-countdown" aria-label="財神借庫報名" hidden>
        <a class="countdown-signup" href="fortune_loan.php" hidden>
          <svg viewBox="0 0 134.25 41.82" preserveAspectRatio="none" aria-hidden="true">
            <path d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z" />
          </svg>
          立即報名
        </a>
        <div class="countdown-units" role="timer" aria-label="報名截止倒數" hidden>
          <div class="countdown-unit">
            <svg viewBox="0 0 400 400" aria-hidden="true">
              <circle r="100" cx="200" cy="200" fill="none" stroke="#efb664" stroke-width="200" />
              <circle class="countdown-progress" r="100" cx="200" cy="200" fill="none" stroke="#fc462d" stroke-width="200" pathLength="100" stroke-dasharray="100" />
            </svg>
            <span class="countdown-value"><span class="countdown-number"></span><span class="countdown-unit-label">天</span></span>
          </div>
          <div class="countdown-unit">
            <svg viewBox="0 0 400 400" aria-hidden="true">
              <circle r="100" cx="200" cy="200" fill="none" stroke="#efb664" stroke-width="200" />
              <circle class="countdown-progress" r="100" cx="200" cy="200" fill="none" stroke="#fc462d" stroke-width="200" pathLength="100" stroke-dasharray="100" />
            </svg>
            <span class="countdown-value"><span class="countdown-number"></span><span class="countdown-unit-label">時</span></span>
          </div>
          <div class="countdown-unit">
            <svg viewBox="0 0 400 400" aria-hidden="true">
              <circle r="100" cx="200" cy="200" fill="none" stroke="#efb664" stroke-width="200" />
              <circle class="countdown-progress" r="100" cx="200" cy="200" fill="none" stroke="#fc462d" stroke-width="200" pathLength="100" stroke-dasharray="100" />
            </svg>
            <span class="countdown-value"><span class="countdown-number"></span><span class="countdown-unit-label">分</span></span>
          </div>
          <div class="countdown-unit">
            <svg viewBox="0 0 400 400" aria-hidden="true">
              <circle r="100" cx="200" cy="200" fill="none" stroke="#efb664" stroke-width="200" />
              <circle class="countdown-progress" r="100" cx="200" cy="200" fill="none" stroke="#fc462d" stroke-width="200" pathLength="100" stroke-dasharray="100" />
            </svg>
            <span class="countdown-value"><span class="countdown-number"></span><span class="countdown-unit-label">秒</span></span>
          </div>
        </div>
        <p class="countdown-ended" role="status" hidden>已結束報名</p>
      </aside>

      <section class="wealth-section wealth-story-area">
        <h2 class="head has-backdrop">
          <span class="head-en" lang="en" aria-hidden="true">PREMIER<br>TAOIST EVENT</span>
          <span class="head-ch" aria-label="道教第一盛事"><span>道</span><span>教</span><span>第</span><span>一</span><span>盛</span><span>事</span></span>
        </h2>
        <p class="content">財神爺感念眾生為財所苦，於聖誕之日大開金輪寶庫，讓有緣信眾向<br class="show-for-large">財神爺借庫，寄託對平安與豐足生活的期盼。</p>
        <p class="content">從虔誠祈願開始，認識借庫的意義，帶著感恩的心迎接新一年的福氣。</p>
        <div class="match-container" tabindex="-1">
          <ul class="matchList grid-x">
              <li class="cell large-auto">
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <button type="button" class="item" aria-label="煉丹" aria-expanded="false" aria-controls="wealth-story-detail" data-detail-video="images/wealth_mp4/alchemy-landscape.webm">
                  <span class="pic-area">
                    <span class="borderbox"><img src="images/wealth-story-border.svg" alt=""></span>
                    <span class="pic">
                      <img src="images/premier_taoist_event_1.webp" alt="" loading="lazy">
                      <video data-src="images/wealth_mp4/alchemy-portrait.webm" autoplay loop muted playsinline aria-hidden="true"></video>
                    </span>
                  </span>
                  <span class="arrow"><img src="images/match-arrow.svg" alt=""></span>
                  <span class="title"><i>{</i>煉丹<i>}</i></span>
                  <span class="content" aria-hidden="true">從虔誠祈願開始，認識借庫的意義，帶著感恩的心迎接新一年的福氣。</span>
                </button>
              </li>
              <li class="cell large-auto">
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <button type="button" class="item" aria-label="發現" aria-expanded="false" aria-controls="wealth-story-detail" data-detail-video="images/wealth_mp4/discovery-landscape.webm">
                  <span class="pic-area">
                    <span class="borderbox"><img src="images/wealth-story-border.svg" alt=""></span>
                    <span class="pic">
                      <img src="images/premier_taoist_event_2.webp" alt="" loading="lazy">
                      <video data-src="images/wealth_mp4/discovery-portrait.webm" autoplay loop muted playsinline aria-hidden="true"></video>
                    </span>
                  </span>
                  <span class="arrow"><img src="images/match-arrow.svg" alt=""></span>
                  <span class="title"><i>{</i>發現<i>}</i></span>
                  <span class="content" aria-hidden="true">財神爺趙公明掌管三界財運、財氣、財庫，感念眾生為財所苦。</span>
                </button>
              </li>
              <li class="cell large-auto">
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <button type="button" class="item" aria-label="開庫" aria-expanded="false" aria-controls="wealth-story-detail" data-detail-video="images/wealth_mp4/treasury-opening-landscape.webm">
                  <span class="pic-area">
                    <span class="borderbox"><img src="images/wealth-story-border.svg" alt=""></span>
                    <span class="pic">
                      <img src="images/premier_taoist_event_3.webp" alt="" loading="lazy">
                      <video data-src="images/wealth_mp4/treasury-opening-portrait.webm" autoplay loop muted playsinline aria-hidden="true"></video>
                    </span>
                  </span>
                  <span class="arrow"><img src="images/match-arrow.svg" alt=""></span>
                  <span class="title"><i>{</i>開庫<i>}</i></span>
                  <span class="content" aria-hidden="true">每年農曆三月十五日財神聖誕，財神爺大開金輪寶庫，讓有緣信眾向財神爺借庫。</span>
                </button>
              </li>
              <li class="cell large-auto">
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <span class="item repeat-layer" aria-hidden="true">
                  <svg viewBox="0 0 364.5 792.5" preserveAspectRatio="none" focusable="false">
                    <image href="images/match-repeat.svg" width="364.5" height="792.5" />
                  </svg>
                </span>
                <button type="button" class="item" aria-label="借庫" aria-expanded="false" aria-controls="wealth-story-detail" data-detail-video="images/wealth_mp4/treasury-borrowing-landscape.webm">
                  <span class="pic-area">
                    <span class="borderbox"><img src="images/wealth-story-border.svg" alt=""></span>
                    <span class="pic">
                      <img src="images/premier_taoist_event_4.webp" alt="" loading="lazy">
                      <video data-src="images/wealth_mp4/treasury-borrowing-portrait.webm" autoplay loop muted playsinline aria-hidden="true"></video>
                    </span>
                  </span>
                  <span class="arrow"><img src="images/match-arrow.svg" alt=""></span>
                  <span class="title"><i>{</i>借庫<i>}</i></span>
                  <span class="content" aria-hidden="true">讓有緣信眾象徵性借取財庫，祈願一整年財運亨通、健康平安。</span>
                </button>
              </li>
          </ul>
          <div class="match-openWrap" id="wealth-story-detail" role="region" aria-label="儀式介紹" aria-hidden="true" inert>
            <button type="button" class="close" aria-label="關閉儀式介紹"><img src="images/match-close.svg" alt=""></button>
            <div class="bg"><video autoplay loop muted playsinline aria-hidden="true"></video></div>
            <div class="article-area">
              <h3 class="title"></h3>
              <p class="content"></p>
            </div>
          </div>
        </div>
      </section>

      <section class="wealth-origin-area" aria-labelledby="wealth-origin-title">
        <div class="origin-copy">
          <h2 class="origin-title" id="wealth-origin-title"><span>典故</span></h2>
          <div class="origin-content">
            <p>財神爺趙公明掌管三界財運、財氣、財庫。</p>
            <p>每年農曆三月十五日財神聖誕，財神爺大開金輪寶庫，</p>
            <p>讓有緣信眾象徵性借取財庫，祈願一整年財運亨通、健康平安。</p>
          </div>
        </div>
        <span class="origin-en" lang="en" aria-hidden="true">ORIGIN</span>
      </section>

      <section class="wealth-section wealth-intro-area">
        <div class="red-envelope-deco one"><img src="images/wealth-bf-yt-ctn-re-deco-2.svg" alt=""></div>
        <div class="red-envelope-deco two"><img src="images/wealth-bf-yt-ctn-re-deco-1.svg" alt=""></div>
        <div class="red-envelope-deco three"><img src="images/wealth-red-dev-deco-1-mb.svg" alt=""></div>
        <div class="red-envelope-deco four"><img src="images/wealth-bf-yt-ctn-re-deco-3.svg" alt=""></div>
        <h1 class="head">什麼是<br>『財神借庫』呢？</h1>
        <p class="content">
          財神爺趙公明掌管三界財運、財氣、財庫。<br class="show-for-large">
          每年農曆三月十五日財神聖誕，財神爺大開金輪寶庫，<br class="show-for-large">
          讓有緣信眾象徵性借取財庫，祈願一整年財運亨通、健康平安。
        </p>
        <a class="wealth-join-btn" href="fortune_loan.php">我要報名</a>
      </section>

      <div class="wealth-area-1">
        <div class="deco-mb-2026">
          <img src="images/wealth-red-dev-deco-1-mb.svg" alt="">
        </div>

        <div class="title" data-r='{"opacity": 0, "y": 30}'><img src="./images/wealth-title.svg" alt=""></div>
        <div class="shine" data-r='{"opacity": 0, "y": 30}'><img src="./images/wealth-shine.png" alt=""></div>
        <div class="sun" data-r='{"opacity": 0, "y": 30}'><img src="./images/wealth-sun.svg" alt=""></div>
        <div class="cloud-container">
          <div class="bg-area">
            <div class="one"><img src="images/w-cloud-3.png" alt=""></div>
            <div class="two"><img src="images/w-cloud-2.png" alt=""></div>
            <div class="red-envelope">
              <div class="close"><img src="./images/red-envelope-close.svg" alt=""></div>
              <div class="opened">
                <img src="./images/red-envelope-open.svg" class="rea-pack-2026" alt="">
                <div class="money money-1"><img src="./images/w-money-1.png" alt=""></div>
                <div class="money money-2"><img src="./images/w-money-2.png" alt=""></div>
                <div class="money money-3"><img src="./images/w-money-3.png" alt=""></div>
              </div>
            </div>
            <div class="three"><img src="images/w-cloud-1.png" alt=""></div>
          </div>
        </div>

      </div>

      <section class="wealth-section wealth-bag-area">
        <h2 class="head has-backdrop"><span class="head-en" lang="en" aria-hidden="true">FORTUNE<br>TREASURY POUCH</span><span class="head-ch">「財神借庫<span class="show-for-large">套組</span>」</span><span class="subhead">借庫內容大公開</span></h2>
        <?php
        $wealthFortuneItems = [
          1 => ['title' => '一桶金', 'img' => 'c', 'content' => '財神爺送你的第一桶金。小小一瓶，祝你把每一分努力，慢慢存成自己的第一桶金。'],
          2 => ['title' => '財庫紅包', 'img' => 'd', 'content' => '把財神爺的祝福收進紅包，隨身攜帶，為每天打拚的自己留一份好運。'],
          3 => ['title' => '疏文＋金紙', 'img' => 'ca', 'content' => '將祈求的心願向神明稟告，再將疏文與金紙一同化於金爐。'],
        ];
        ?>
        <div class="giftmoneyWrap">
          <div class="swiper fortune-carousel">
            <div class="fortune-stage">
              <span class="fortune-object" data-i="0"><img src="images/wealth_fortune_b_a_1.png" alt="財神借庫套組" loading="lazy"></span>
              <?php foreach ($wealthFortuneItems as $index => $item) : ?>
                <button type="button" class="fortune-object" data-i="<?= $index ?>" aria-label="<?= $item['title'] ?>">
                  <img src="images/wealth_fortune_<?= $item['img'] ?>_a_1.png" alt="" loading="lazy">
                </button>
              <?php endforeach; ?>
            </div>
            <div class="swiper-wrapper">
              <?php foreach ($wealthFortuneItems as $index => $item) : ?>
                <div class="swiper-slide">
                  <h3 class="title"><button type="button" class="fortune-slide-trigger" data-i="<?= $index ?>"><i>{</i><?= $item['title'] ?><i>}</i></button></h3>
                  <p class="content"><?= $item['content'] ?></p>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="fortune-controls">
              <button type="button" class="fortune-prev" aria-label="上一個借庫品項"><img src="images/fortune-arrow-prev.svg" alt=""></button>
              <div class="swiper-pagination"></div>
              <button type="button" class="fortune-next" aria-label="下一個借庫品項"><img src="images/fortune-arrow-next.svg" alt=""></button>
            </div>
          </div>
          <ul class="giftmoneyList">
            <?php foreach ($wealthFortuneItems as $index => $item) : ?>
              <li data-i="<?= $index ?>">
                <button type="button" data-i="<?= $index ?>">
                  <span class="title"><i>{</i><?= $item['title'] ?><i>}</i></span>
                </button>
                <p class="content"><?= $item['content'] ?></p>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </section>

      <div class="wealth-cream-area">
        <section class="wealth-section wealth-flow-area">
          <img class="flow-logo" src="images/wealth_logo.svg" alt="台中廣天宮" loading="lazy">
          <h2 class="head has-backdrop"><span class="head-en" lang="en" aria-hidden="true">PROCEDURE</span>「財神借庫」儀式流程</h2>
          <?php
          $wealthFlowItems = [
            [
              'img' => 'images/wealth-loan-step-1.jpg',
              'num' => '壹',
              'num_img' => 'images/tip-1.svg',
              'content' => '前往財神借庫服務處，填寫【借庫單】。【財神借庫袋】結緣金 $500元，不找零，請自備零錢。',
            ],
            [
              'img' => 'images/wealth-loan-step-2.jpg',
              'num' => '貳',
              'num_img' => 'images/tip-2.svg',
              'content' => '填寫借庫疏文，並在借庫金紙與疏文按蓋大拇指手印。',
            ],
            [
              'img' => 'images/wealth-loan-step-3.jpg',
              'num' => '參',
              'num_img' => 'images/tip-3.svg',
              'content' => '將疏文繳交執事人員並領取財神爺【財庫紅包】。',
            ],
            [
              'img' => 'images/wealth-loan-step-4.jpg',
              'num' => '肆',
              'num_img' => 'images/tip-4.svg',
              'content' => '手持財庫紅包與香，向財神爺祈福。',
            ],
            [
              'img' => 'images/wealth-loan-step-5.jpg',
              'num' => '伍',
              'num_img' => 'images/tip-5.svg',
              'content' => '將財庫紅包過爐。',
            ],
            [
              'img' => 'images/wealth-loan-step-6.jpg',
              'num' => '陸',
              'num_img' => 'images/tip-6.svg',
              'content' => '將借庫金紙送入金爐焚化。',
            ],
          ];
          ?>
          <div class="flow-carousel-layout">
            <div class="swiper flow-carousel">
              <div class="swiper-wrapper">
                <?php foreach ($wealthFlowItems as $item): ?>
                  <div class="swiper-slide">
                    <div class="wealth-pic"><img src="<?= $item['img'] ?>" alt="財神借庫流程<?= $item['num'] ?>" loading="lazy"></div>
                    <div class="num"><img src="<?= $item['num_img'] ?>" alt="<?= $item['num'] ?>" loading="lazy"></div>
                    <p class="card-text"><?= $item['content'] ?></p>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="flow-controls">
              <button class="wealth-carousel-arrow flow-prev" type="button" aria-label="上一個流程"></button>
              <div class="swiper-pagination"></div>
              <button class="wealth-carousel-arrow flow-next" type="button" aria-label="下一個流程"></button>
            </div>
          </div>
        </section>

        <section class="wealth-section wealth-envelope-area">
          <h2 class="head has-backdrop"><span class="head-en" lang="en" aria-hidden="true">CARE / GUIDE</span>財庫紅包使用指南</h2>
          <ul class="wealth-list">
            <li>
              <div class="wealth-pic"><img src="images/wealth_rd_1.png" alt="財庫紅包使用指南壹" loading="lazy"></div>
              <div class="guide-content">
                <img class="num" src="images/tip-1.svg" alt="壹" loading="lazy">
                <p class="card-text">請將加持過的財庫紅包隨身攜帶，保祐全年順利。</p>
              </div>
            </li>
            <li>
              <div class="wealth-pic"><img src="images/wealth_rd_2.png" alt="財庫紅包使用指南貳" loading="lazy"></div>
              <div class="guide-content">
                <img class="num" src="images/tip-2.svg" alt="貳" loading="lazy">
                <p class="card-text">請保持財庫紅包完整，不要隨意打開或丟棄，以免影響財運。</p>
              </div>
            </li>
            <li>
              <div class="wealth-pic"><img src="images/wealth_rd_3.png" alt="財庫紅包使用指南參" loading="lazy"></div>
              <div class="guide-content">
                <img class="num" src="images/tip-3.svg" alt="參" loading="lazy">
                <p class="card-text">下一年以前將財庫紅包帶回還庫，延續來年財運，年年不斷。</p>
              </div>
            </li>
          </ul>
        </section>

        <section class="wealth-section wealth-gallery-area">
          <h2 class="head has-backdrop"><span class="head-en" lang="en" aria-hidden="true">RECAP</span>花絮</h2>
          <div class="wealth-gallery-year-picker" role="group" aria-label="花絮年度">
            <button type="button" class="wealth-gallery-year-arrow is-prev" aria-label="上一個年份"
              :aria-disabled="String(selectedYear === years[0])" @click="stepYear(-1)">
              <img src="./images/btn-next-white.svg" alt="">
            </button>
            <div ref="yearMenu" class="swiper wealth-gallery-years">
              <div class="swiper-wrapper">
                <div v-for="year in years" :key="year" class="swiper-slide">
                  <button type="button" class="wealth-gallery-btn"
                    :aria-pressed="String(year === selectedYear)" @click="selectGallery(year, selectedType)">
                    <svg viewBox="0 0 161.91 62.91" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                      <path class="frame" d="M151.73,62.91H10.18c0-5.62-4.56-10.18-10.18-10.18V10.18C5.62,10.18,10.18,5.62,10.18,0H151.73c0,5.62,4.56,10.18,10.18,10.18V52.73c-5.62,0-10.18,4.56-10.18,10.18Z" />
                      <path class="trim" d="M147.09,7.55c0,4.42,3.58,8,8,8v31.92c-4.42,0-8,3.58-8,8M148.82,18.88V44.14M15.78,55.48c0-4.42-3.58-8-8-8V15.55c4.42,0,8-3.58,8-8M13.3,18.88V44.14" />
                    </svg>
                    <span>{{ year }}</span>
                  </button>
                </div>
              </div>
            </div>
            <button type="button" class="wealth-gallery-year-arrow" aria-label="下一個年份"
              :aria-disabled="String(selectedYear === years[years.length - 1])" @click="stepYear(1)">
              <img src="./images/btn-next-white.svg" alt="">
            </button>
          </div>
          <div class="wealth-gallery-menu wealth-gallery-types" role="group" aria-label="花絮分類">
            <button v-for="type in types" :key="type.id" type="button" class="wealth-gallery-btn"
              :aria-pressed="String(type.id === selectedType)" @click="selectGallery(selectedYear, type.id)">{{ type.label }}</button>
          </div>
          <div :key="galleryKey + '-' + pageSize" ref="carousel" class="swiper">
            <div class="swiper-wrapper">
              <div v-for="(page, pageIndex) in pages" :key="pageIndex" class="swiper-slide">
                <ul class="wealth-list galleryList">
                  <li v-for="(photo, photoIndex) in page" :key="photoIndex">
                    <button v-if="photo" type="button" class="wealth-gallery-photo"
                      :aria-label="selectedYear + ' 年度' + galleryType.label + '，放大照片 ' + (pageIndex * pageSize + photoIndex + 1)"
                      @click="openLightbox(photo)">
                      <span class="wealth-pic"><img :src="photo" alt="" loading="lazy"></span>
                      <span class="wealth-gallery-caption">
                        <span class="wealth-gallery-title">{{ selectedYear }} 年度{{ galleryType.label }}</span>
                      </span>
                    </button>
                    <div v-else class="wealth-pic" aria-hidden="true"></div>
                  </li>
                </ul>
              </div>
            </div>
            <div ref="pagination" class="swiper-pagination" :hidden="pages.length < 2"></div>
          </div>
          <dialog ref="lightbox" class="wealth-gallery-lightbox" aria-label="花絮照片"
            @cancel.prevent="closeLightbox" @keydown.left.stop.prevent="stepLightbox(-1)" @keydown.right.stop.prevent="stepLightbox(1)">
            <div class="lightbox-content" @click.self="closeLightbox">
              <button type="button" class="lightbox-close" aria-label="關閉" autofocus @click="closeLightbox">×</button>
              <button type="button" class="lightbox-arrow" aria-label="上一張" @click="stepLightbox(-1)">
                <img src="./images/fortune-arrow-prev.svg" alt="">
              </button>
              <div ref="lightboxCarousel" class="swiper lightbox-swiper">
                <div class="swiper-wrapper">
                  <div v-for="photo in photos" :key="photo" class="swiper-slide">
                    <img class="lightbox-picture" :src="photo" alt="花絮照片" loading="lazy" draggable="false">
                  </div>
                </div>
              </div>
              <button type="button" class="lightbox-arrow" aria-label="下一張" @click="stepLightbox(1)">
                <img src="./images/fortune-arrow-next.svg" alt="">
              </button>
            </div>
          </dialog>
        </section>

        <section class="wealth-section wealth-share-area">
          <h2 class="head has-backdrop" id="wealth-share-heading"><span class="head-en" lang="en" aria-hidden="true">SHARE</span>信徒分享</h2>
          <div class="share-carousel">
            <div class="swiper" id="wealth-share-posts" aria-labelledby="wealth-share-heading">
              <div class="swiper-wrapper">
                <div class="swiper-slide">
                  <div class="share-embed">
                    <blockquote class="instagram-media" data-instgrm-permalink="https://www.instagram.com/p/DgPaWpbExh8/" data-instgrm-version="14"></blockquote>
                  </div>
                </div>
                <div class="swiper-slide">
                  <div class="share-embed">
                    <blockquote class="instagram-media" data-instgrm-permalink="https://www.instagram.com/p/DgMu6DUn_Bf/" data-instgrm-version="14"></blockquote>
                  </div>
                </div>
                <div class="swiper-slide">
                  <div class="share-embed">
                    <blockquote class="instagram-media" data-instgrm-permalink="https://www.instagram.com/reel/DgXJWplOktf/" data-instgrm-version="14"></blockquote>
                  </div>
                </div>
                <div class="swiper-slide">
                  <div class="share-embed">
                    <blockquote class="instagram-media" data-instgrm-permalink="https://www.instagram.com/p/DgKKeGwkftf/" data-instgrm-version="14"></blockquote>
                  </div>
                </div>
                <div class="swiper-slide">
                  <div class="share-embed">
                    <blockquote class="instagram-media" data-instgrm-permalink="https://www.instagram.com/p/DgHl9IrE7N9/" data-instgrm-version="14"></blockquote>
                  </div>
                </div>
                <div class="swiper-slide">
                  <div class="share-embed">
                    <blockquote class="instagram-media" data-instgrm-permalink="https://www.instagram.com/reel/DgR7-VxnkO8/" data-instgrm-version="14"></blockquote>
                  </div>
                </div>
              </div>
            </div>
            <div class="share-controls" hidden>
              <button type="button" class="wealth-carousel-arrow share-prev" aria-label="上一則 Instagram 貼文" aria-controls="wealth-share-posts"></button>
              <div class="swiper-pagination share-pagination" role="group" aria-label="貼文分頁"></div>
              <button type="button" class="wealth-carousel-arrow share-next" aria-label="下一則 Instagram 貼文" aria-controls="wealth-share-posts"></button>
            </div>
          </div>
        </section>

        <section class="wealth-section c-qa-area wealth-compare-area">
          <h2 class="head has-backdrop"><span class="head-en" lang="en" aria-hidden="true">RITUAL<br>COMPARISON</span>儀式意義對照</h2>
          <ul class="qaList">
            <li>
              <div class="compare-heading">
                <h3 class="title" id="wealth-compare-title-0">求財</h3>
                <button type="button" class="arrow" aria-labelledby="wealth-compare-title-0" aria-expanded="false" aria-controls="wealth-compare-answer-0">
                  <svg xmlns="http://www.w3.org/2000/svg" width="41.87" height="41.87" viewBox="0 0 42 42" aria-hidden="true">
                    <circle class="cls-1" cx="21" cy="21" r="20" />
                    <path class="cls-2" d="M8.59,17.16,18.82,27.39a3,3,0,0,1,4.24,0L33.29,17.16" />
                  </svg>
                </button>
              </div>
              <div class="answer" id="wealth-compare-answer-0">
                <div class="answer-content">
                  <div class="answer-text">
                    <p>「求財」</p>
                    <p>是向財神爺祈求未來的財運以及財氣。</p>
                  </div>
                  <div class="compare-picture is-closeup">
                    <img src="images/premier_taoist_event_2.webp" alt="求財" loading="lazy">
                  </div>
                </div>
              </div>
            </li>
            <li>
              <div class="compare-heading">
                <h3 class="title" id="wealth-compare-title-1">補庫</h3>
                <button type="button" class="arrow" aria-labelledby="wealth-compare-title-1" aria-expanded="false" aria-controls="wealth-compare-answer-1">
                  <svg xmlns="http://www.w3.org/2000/svg" width="41.87" height="41.87" viewBox="0 0 42 42" aria-hidden="true">
                    <circle class="cls-1" cx="21" cy="21" r="20" />
                    <path class="cls-2" d="M8.59,17.16,18.82,27.39a3,3,0,0,1,4.24,0L33.29,17.16" />
                  </svg>
                </button>
              </div>
              <div class="answer" id="wealth-compare-answer-1">
                <div class="answer-content">
                  <div class="answer-text">
                    <p>「補庫」</p>
                    <p>化解累世冤債，修補財庫破損。</p>
                  </div>
                  <div class="compare-picture is-square">
                    <img src="images/premier_taoist_event_4.webp" alt="補庫" loading="lazy">
                  </div>
                </div>
              </div>
            </li>
            <li>
              <div class="compare-heading">
                <h3 class="title" id="wealth-compare-title-2">一六八錦囊妙計發財錢母</h3>
                <button type="button" class="arrow" aria-labelledby="wealth-compare-title-2" aria-expanded="false" aria-controls="wealth-compare-answer-2">
                  <svg xmlns="http://www.w3.org/2000/svg" width="41.87" height="41.87" viewBox="0 0 42 42" aria-hidden="true">
                    <circle class="cls-1" cx="21" cy="21" r="20" />
                    <path class="cls-2" d="M8.59,17.16,18.82,27.39a3,3,0,0,1,4.24,0L33.29,17.16" />
                  </svg>
                </button>
              </div>
              <div class="answer" id="wealth-compare-answer-2">
                <div class="answer-content">
                  <div class="answer-text">
                    <p>錢滾錢 一路發</p>
                    <p>向財神爺借一六八錦囊妙計發財錢母，以母帶子、<br class="show-for-large">子生孫的方式，生生不息的將四方錢財聚集起來。</p>
                  </div>
                  <div class="compare-picture">
                    <img src="images/wealth-wealth-loan-img-1.jpg" alt="一六八錦囊妙計發財錢母" loading="lazy">
                  </div>
                </div>
              </div>
            </li>
          </ul>
        </section>

        <section class="c-qa-area wealth-faq-area">
          <div class="head">
            <span class="head-en" aria-hidden="true">FAQ</span>
            <h2 class="head-ch">常見問題</h2>
          </div>

          <ul class="qaList">
            <li>
              <button type="button" class="title" aria-expanded="false">為何下元節需要補財庫？</button>
              <div class="answer">
                <div class="answer-content">
                  <div class="answer-text">「上元節」就是在年初預先補財庫請天官大帝許一年的平安,所以稱為「許平安日」,下元節就是感謝神明在這一年的保佑,所以稱為「謝平安日」,所以在這一天補庫的意思就是在清償這一年所欠下的冤債,避免把冤債帶到明年或「來世」，成為「來世」的災厄。</div>
                </div>
              </div>

              <div class="arrow">
                <img class="hide-for-large" src="./images/weath-open-arrow.svg" alt="">
                <svg class="show-for-large" xmlns="http://www.w3.org/2000/svg" width="41.87" height="41.87" viewBox="0 0 41.87 41.87" aria-hidden="true">
                  <circle class="cls-1" cx="20.94" cy="20.94" r="20.44"
                    transform="translate(-8.67 20.94) rotate(-45)" />
                  <path class="cls-2" d="M8.59,17.16,18.82,27.39a3,3,0,0,1,4.24,0L33.29,17.16" />
                </svg>
              </div>
            </li>

            <li>
              <button type="button" class="title" aria-expanded="false">要如何才能參加法會呢？</button>
              <div class="answer">
                <div class="answer-content">
                  <div class="answer-text">
                    就一般平常日而言，都是點10炷香。<br>
                    法會期間則是6炷香，宮外天公爐三炷，宮內主爐三炷。<br>
                  </div>
                </div>
              </div>

              <div class="arrow">
                <img class="hide-for-large" src="./images/weath-open-arrow.svg" alt="">
                <svg class="show-for-large" xmlns="http://www.w3.org/2000/svg" width="41.87" height="41.87" viewBox="0 0 41.87 41.87" aria-hidden="true">
                  <circle class="cls-1" cx="20.94" cy="20.94" r="20.44"
                    transform="translate(-8.67 20.94) rotate(-45)" />
                  <path class="cls-2" d="M8.59,17.16,18.82,27.39a3,3,0,0,1,4.24,0L33.29,17.16" />
                </svg>
              </div>
            </li>
          </ul>
        </section>
      </div>
    </section>
  </div>

  <?php include 'footer.php'; ?>
  <?php include 'script.php'; ?>
  <script async src="https://www.instagram.com/embed.js"></script>

  <script>
    // 報名倒計時
    (function() {
      // 設定值皆用台灣時間（UTC+8），格式為「民國年/月/日/時」，時為 00–23。
      // startDate 是天數進度圈的起算時間，必須早於 endDate。
      const startDate = "115/11/30/00"
      // endDate 決定倒數歸零時間，未填時隱藏整個倒數區。
      const endDate = "116/04/21/00"
      if (!endDate?.trim()) return

      const countdown = document.querySelector(".wealth-countdown")
      const trigger = document.querySelector(".wealth-countdown-trigger")
      const signup = countdown.querySelector(".countdown-signup")
      const units = countdown.querySelector(".countdown-units")
      const ended = countdown.querySelector(".countdown-ended")
      const numbers = units.querySelectorAll(".countdown-number")
      const rings = units.querySelectorAll(".countdown-progress")

      function parseTaiwanDate(date) {
        const [year, month, day, hour] = date.split("/").map(Number)
        // 民國年加 1911 轉西元，台灣時間減 8 小時轉成 UTC。
        return Date.UTC(year + 1911, month - 1, day, hour - 8)
      }

      const startTime = parseTaiwanDate(startDate)
      const endTime = parseTaiwanDate(endDate)
      const duration = endTime - startTime
      const daySteps = Math.floor(duration / 86400000) + 1

      function updateCountdown() {
        // 截止時間減去目前時間得到剩餘毫秒，歸零時顯示「已結束報名」。
        const remaining = endTime - Date.now()
        if (remaining <= 0) {
          signup.hidden = true
          units.hidden = true
          ended.hidden = false
          return
        }

        // 剩餘秒數無條件進位，再拆成天、時、分、秒，避免提早顯示 0 秒。
        const totalSeconds = Math.ceil(remaining / 1000)
        const days = Math.floor(totalSeconds / 86400)
        const hours = Math.floor(totalSeconds / 3600) % 24
        const minutes = Math.floor(totalSeconds / 60) % 60
        const seconds = totalSeconds % 60
        const values = [days, hours, minutes, seconds]
        // 天圈起算前維持空圈。各圈從最大剩餘數字的一格開始，倒數到 0 時填滿。
        const progress = [
          remaining > duration ? 0 : (daySteps - days) / daySteps,
          (24 - hours) / 24,
          (60 - minutes) / 60,
          (60 - seconds) / 60
        ]

        numbers.forEach((number, index) => {
          number.textContent = index === 0 ? values[index] : String(values[index]).padStart(2, "0")
          // 紅色弧段固定從 12 點起算，沿順時針方向填入對應比例。
          rings[index].setAttribute("stroke-dasharray", `${progress[index] * 100} 100`)
        })

        signup.hidden = false
        units.hidden = false
        window.setTimeout(updateCountdown, (remaining % 1000) || 1000)
      }

      updateCountdown()
      countdown.hidden = false

      let scrollStopTimer = null

      function updateCountdownVisibility() {
        const pastTrigger = window.scrollY >= trigger.getBoundingClientRect().height
        countdown.classList.toggle("is-visible", scrollStopTimer === null && pastTrigger)
      }

      function hideCountdownWhileScrolling() {
        window.clearTimeout(scrollStopTimer)
        scrollStopTimer = window.setTimeout(() => {
          scrollStopTimer = null
          updateCountdownVisibility()
        }, 500)
        countdown.classList.remove("is-visible")
      }

      updateCountdownVisibility()
      window.addEventListener("scroll", hideCountdownWhileScrolling, { passive: true })
      window.addEventListener("resize", updateCountdownVisibility)
    })();

    (function() {
      const $wealth = $(".onePageWealthWrap")
      const media = {
        desktop: window.matchMedia("(min-width: 64em)"),
        mobile: window.matchMedia("(max-width: 39.99875em)"),
        reducedMotion: wealthReducedMotion
      }

      // 初始化順序：導覽、內容互動、輪播與版面量測，最後建立開場動畫。
      initHeader()
      initPageShare()
      initStory()
      initFortune()
      initFlowCarousel()
      initSceneLayout()
      initAccordions()
      initGallery()
      initShareCarousel()
      initOpeningAnimation()

      function initHeader() {
        const $header = $(".logo-fixed, .topmenuWrap")
        $(window).on("scroll", function() {
          $header.toggleClass("is-red", $(this).scrollTop() < 100)
        }).trigger("scroll")
      }

      function initPageShare() {
        const share = $wealth.find(".wealth-page-share")[0]
        const section = share.parentElement
        const storyCards = section.querySelector(".match-container")
        const shareArea = share.querySelector(".share-area")
        const video = share.querySelector(".share-video-content video")
        const shareLabel = share.querySelector(".share-label")
        const videoTitle = share.querySelector(".share-video-title")
        const topButton = share.querySelector(".share-top")
        const topLabel = topButton.querySelector(".share-top-label")
        const lightSection = section.querySelector(".wealth-cream-area")
        const footer = document.querySelector(".footerWrap")
        const pageUrl = new URL(window.location.href)
        pageUrl.hash = ""
        const encodedUrl = encodeURIComponent(pageUrl.href)
        share.querySelector(".share-facebook").href = `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}`
        share.querySelector(".share-line").href = `https://social-plugins.line.me/lineit/share?url=${encodedUrl}`

        topButton.addEventListener("click", () => {
          storyCards.focus({ preventScroll: true })
          storyCards.scrollIntoView({ behavior: media.reducedMotion.matches ? "instant" : "smooth" })
        })

        const status = share.querySelector(".share-copy-status")
        share.querySelector(".share-copy").addEventListener("click", async () => {
          try {
            if (navigator.clipboard) {
              await navigator.clipboard.writeText(pageUrl.href)
              status.textContent = "已複製連結"
              return
            }
          } catch {
            // 瀏覽器拒絕存取剪貼簿時，讓使用者手動複製。
          }
          window.prompt("複製此頁連結", pageUrl.href)
        })

        function updateVisibility() {
          const { top } = section.getBoundingClientRect()
          const labelTop = shareLabel.getBoundingClientRect().top
          // 頁尾曲線可能覆蓋米色區末端。讓標籤先變色，再隨浮動欄退出。
          const lightBounds = lightSection.getBoundingClientRect()
          const footerTop = footer.getBoundingClientRect().top
          const lightEnd = Math.min(lightBounds.bottom, footerTop)
          const anchor = (labelTop + videoTitle.getBoundingClientRect().bottom) / 2
          const showTop = top <= window.innerHeight * .2
          const isVisible = showTop && lightEnd >= (anchor + labelTop) / 2
          const topBounds = topLabel.getBoundingClientRect()
          share.classList.toggle("is-over-light-section", anchor >= lightBounds.top && anchor < lightEnd)
          share.classList.toggle("is-top-over-footer", footerTop <= topBounds.top + topBounds.height / 2)
          share.classList.toggle("is-top-only", showTop && !isVisible)
          share.inert = !showTop
          shareArea.inert = !isVisible

          if (isVisible === share.classList.contains("is-visible")) return

          share.classList.toggle("is-visible", isVisible)

          if (isVisible) {
            if (!video.hasAttribute("src")) video.src = video.dataset.src
            video.play().catch(() => {})
          } else {
            video.pause()
          }
        }

        updateVisibility()
        window.addEventListener("scroll", updateVisibility, { passive: true })
        window.addEventListener("resize", updateVisibility)
      }

      function initStory() {
        const $story = $wealth.find(".wealth-story-area")
        const $storyButtons = $story.find(".matchList button.item")
        const $storyItems = $storyButtons.closest("li")
        const $cardVideos = $storyButtons.find("video")
        const $storyDetail = $story.find(".match-openWrap")
        const detailVideo = $storyDetail.find("video")[0]
        let storyTrigger

        function playStoryVideo(video, src, restart) {
          if (video.getAttribute("src") !== src) {
            video.src = src
          } else if (restart) {
            video.currentTime = 0
          }
          video.play().then(function() {
            if (!video.paused) video.classList.add("is-playing")
          }).catch(function() {})
        }

        function stopStoryVideo() {
          this.pause()
          this.classList.remove("is-playing")
        }

        // 等關閉轉場（.6s）結束再卸除來源，釋放大圖影片佔用的緩衝與解碼記憶體。
        function releaseDetailVideo() {
          if ($storyDetail.hasClass("is-open") || !detailVideo.getAttribute("src")) return
          detailVideo.removeAttribute("src")
          detailVideo.load()
          detailVideo.classList.remove("is-playing")
        }

        function closeStoryDetail() {
          detailVideo.pause()
          setTimeout(releaseDetailVideo, 600)
          $storyDetail.removeClass("is-open").attr("aria-hidden", "true").prop("inert", true)
          $storyButtons.attr("aria-expanded", "false")
          if (storyTrigger) storyTrigger.focus({
            preventScroll: true
          })
          storyTrigger = null
        }

        $storyItems.on("pointerenter pointerleave", function(event) {
          if (!media.desktop.matches || event.pointerType === "touch") return
          const video = this.querySelector("video")
          if (event.type === "pointerleave") {
            stopStoryVideo.call(video)
          } else if (!$storyDetail.hasClass("is-open") && canWealthAutoplayVideo()) {
            playStoryVideo(video, video.dataset.src, false)
          }
        })

        $storyButtons.on("click", function() {
          const $button = $(this)
          $cardVideos.each(stopStoryVideo)

          if (media.desktop.matches) {
            storyTrigger = this
            $storyButtons.attr("aria-expanded", "false")
            $button.attr("aria-expanded", "true")
            $storyDetail.find(".article-area .title").html($button.find(".title").html())
            $storyDetail.find(".article-area .content").text($button.find(".content").text())
            $storyDetail.addClass("is-open").attr("aria-hidden", "false").prop("inert", false)
            playStoryVideo(detailVideo, this.dataset.detailVideo, true)
            $storyDetail.find(".close")[0].focus({
              preventScroll: true
            })
          } else {
            const $item = $button.closest("li")
            const isOpen = $item.hasClass("is-open")
            $storyButtons.attr("aria-expanded", "false").find(".content").attr("aria-hidden", "true")
            $storyItems.removeClass("is-open")
            if (!isOpen) {
              $item.addClass("is-open")
              $button.attr("aria-expanded", "true").find(".content").attr("aria-hidden", "false")
              const video = this.querySelector("video")
              playStoryVideo(video, video.dataset.src, true)
            }
          }
        })

        $storyDetail.find(".close, .bg").on("click", closeStoryDetail)
        $story.on("keydown", function(event) {
          if (event.key === "Escape" && $storyDetail.hasClass("is-open")) closeStoryDetail()
        })

        // 已展開的卡片或大圖影片捲出畫面時暫停，捲回來再繼續。
        const storyVideoObserver = new IntersectionObserver(function(entries) {
          entries.forEach(function(entry) {
            const video = entry.target
            const isActive = video === detailVideo ?
              $storyDetail.hasClass("is-open") :
              $(video).closest("li").hasClass("is-open")
            if (!entry.isIntersecting) {
              video.pause()
            } else if (isActive && video.getAttribute("src")) {
              video.play().catch(function() {})
            }
          })
        })
        $cardVideos.add(detailVideo).each(function() {
          storyVideoObserver.observe(this)
        })
        media.desktop.addEventListener("change", function() {
          closeStoryDetail()
          $cardVideos.each(stopStoryVideo)
          $storyItems.removeClass("is-open")
          $storyButtons.find(".content").attr("aria-hidden", "true")
        })
      }

      function initFortune() {
        const $fortune = $wealth.find(".wealth-bag-area")
        const $fortuneObjects = $fortune.find("button.fortune-object")
        const $fortuneItems = $fortune.find(".giftmoneyList li")
        let fortuneSwiper
        let fortuneSlide = 0

        function showFortuneItem(index) {
          $fortuneItems.removeClass("current").filter('[data-i="' + index + '"]').addClass("current")
          $fortuneItems.find(".content").attr("aria-hidden", "true")
          $fortuneItems.filter(".current").find(".content").attr("aria-hidden", "false")
        }

        $fortune.find("button.fortune-object, .giftmoneyList li").on("mouseenter focusin click", function() {
          if (media.desktop.matches) showFortuneItem(this.dataset.i)
        }).on("mouseleave", function() {
          if (media.desktop.matches) showFortuneItem(null)
        }).on("focusout", function(event) {
          if (media.desktop.matches && !this.contains(event.relatedTarget)) showFortuneItem(null)
        })

        function animateFortuneObject(slideIndex) {
          if (media.reducedMotion.matches) return

          const image = $fortuneObjects.eq(slideIndex).find("img")[0]
          const animation = image.getAnimations().find(animation => animation.animationName === "wealth-fortune-hover")
          if (animation) animation.currentTime = 0
          else image.classList.add("is-tapped")
        }

        $fortuneObjects.add($fortune.find(".fortune-slide-trigger")).on("click", function() {
          if (!fortuneSwiper) return
          const slideIndex = Number(this.dataset.i) - 1
          if (fortuneSwiper.activeIndex === slideIndex) animateFortuneObject(slideIndex)
          else fortuneSwiper.slideTo(slideIndex)
        })

        $fortuneObjects.find("img").on("animationend animationcancel", function(event) {
          if (event.originalEvent.animationName === "wealth-fortune-hover") this.classList.remove("is-tapped")
        })

        function updateFortuneSlides(swiper) {
          swiper.slides.forEach((slide, index) => {
            slide.toggleAttribute("inert", index !== swiper.activeIndex)
          })
        }

        function updateFortuneCarousel() {
          if (media.desktop.matches) {
            if (fortuneSwiper) {
              fortuneSlide = fortuneSwiper.activeIndex
              fortuneSwiper.destroy(true, true)
              fortuneSwiper = null
            }
            return
          }
          if (fortuneSwiper) return

          fortuneSwiper = new Swiper($fortune.find(".fortune-carousel")[0], {
            initialSlide: fortuneSlide,
            slidesPerView: 1,
            touchEventsTarget: "container",
            effect: "fade",
            fadeEffect: { crossFade: true },
            speed: media.reducedMotion.matches ? 0 : 1000,
            navigation: {
              nextEl: $fortune.find(".fortune-next")[0],
              prevEl: $fortune.find(".fortune-prev")[0]
            },
            pagination: {
              el: $fortune.find(".fortune-controls .swiper-pagination")[0],
              clickable: true
            },
            keyboard: {
              enabled: true,
              onlyInViewport: true
            },
            on: {
              init: updateFortuneSlides,
              slideChange(swiper) {
                if (!swiper.initialized) return
                updateFortuneSlides(swiper)
                animateFortuneObject(swiper.activeIndex)
              }
            }
          })
        }

        showFortuneItem(null)
        media.desktop.addEventListener("change", updateFortuneCarousel)
        updateFortuneCarousel()
      }

      function initFlowCarousel() {
        const $flow = $wealth.find(".wealth-flow-area")
        new Swiper($flow.find(".flow-carousel")[0], {
          slidesPerView: 1,
          effect: "fade",
          fadeEffect: {
            crossFade: true
          },
          speed: media.reducedMotion.matches ? 0 : 600,
          navigation: {
            nextEl: $flow.find(".flow-next")[0],
            prevEl: $flow.find(".flow-prev")[0]
          },
          pagination: {
            el: $flow.find(".swiper-pagination")[0],
            clickable: true
          },
          keyboard: {
            enabled: true,
            onlyInViewport: true
          }
        })
      }

      function initSceneLayout() {
        const animationArea = $wealth.find(".wealth-area-1")[0]
        const animationClouds = animationArea.querySelector(".cloud-container .bg-area")
        const foregroundCloud = animationClouds.querySelector(".three img")
        const redEnvelope = animationClouds.querySelector(".red-envelope")

        function updateAnimationClearance() {
          const animationBottom = animationArea.getBoundingClientRect().bottom
          const artworkBottom = animationClouds.getBoundingClientRect().bottom
          const cloudBounds = foregroundCloud.getBoundingClientRect()
          // 前景雲圖從約 56% 高度起已是實色，在這裡裁掉後方的紅包底部。
          const envelopeCutoff = Math.min(artworkBottom, cloudBounds.top + cloudBounds.height * 0.56) - 2
          const envelopeTrim = redEnvelope.getBoundingClientRect().bottom - envelopeCutoff
          redEnvelope.style.setProperty("--wealth-envelope-trim", envelopeTrim + "px")

          const clearance = Math.max(0, Math.ceil(artworkBottom - animationBottom))
          const spacing = clearance + "px"

          if (animationArea.style.getPropertyValue("--wealth-animation-clearance") !== spacing) {
            animationArea.style.setProperty("--wealth-animation-clearance", spacing)
            ScrollTrigger.refresh(true)
          }
        }

        const animationResize = new ResizeObserver(updateAnimationClearance)
        animationResize.observe(animationArea)
        animationResize.observe(animationClouds)
        animationResize.observe(foregroundCloud)
        animationResize.observe(redEnvelope)
        updateAnimationClearance()
      }

      function initAccordions() {
        // 只由標題與箭頭切換，點選答案內文時不收合。
        $wealth.find(".wealth-faq-area .qaList li").on("click", "button.title, .arrow", function() {
          const $item = $(this).closest("li").toggleClass("is-open")
          $item.children("button.title").attr("aria-expanded", $item.hasClass("is-open"))
        })

        $wealth.find(".wealth-compare-area button.arrow").on("click", function() {
          const $item = $(this).closest("li").toggleClass("is-open")
          this.setAttribute("aria-expanded", $item.hasClass("is-open"))
        })

        $wealth.find(".c-qa-area .qaList .answer").on("transitionend", function(event) {
          if (event.target === this && event.originalEvent.propertyName === "grid-template-rows") {
            ScrollTrigger.refresh()
          }
        })
      }

      function initGallery() {
        const galleryCurrentYear = Number(new Intl.DateTimeFormat("en", {
          year: "numeric",
          timeZone: "Asia/Taipei"
        }).format(new Date()))
        const lastGalleryYear = Math.max(2027, galleryCurrentYear)
        const galleryElement = $wealth.find(".wealth-gallery-area")[0]
        let yearSwiper
        let gallerySwiper
        let lightboxSwiper
        // 版型預覽暫用站內素材，每組四張依序重複。
        const galleryPhotos = {
          "2024-prepare": [
            "./images/album-1.jpg",
            "./images/album-2.jpg",
            "./images/fortune-feature-1.jpg",
            "./images/fortune-feature-2.jpg"
          ],
          "2024-ritual": [
            "./images/c-pic-1.jpg",
            "./images/c-pic-2.jpg",
            "./images/c-pic-3.jpg",
            "./images/c-trans.jpg"
          ],
          "2025-prepare": [
            "./images/c-give-pic-1.jpg",
            "./images/c-give-pic-2.jpg",
            "./images/sd-c-1.jpg",
            "./images/sd-pic.jpg"
          ],
          "2025-ritual": [
            "./images/sd-e-1.jpg",
            "./images/sd-e-2.jpg",
            "./images/sd-e-3.jpg",
            "./images/sd-trans-1.jpg"
          ],
          "2026-prepare": [
            "./images/fortune-feature-1.jpg",
            "./images/fortune-feature-2.jpg",
            "./images/xiayuan-feature-1.jpg",
            "./images/xiayuan-feature-2.jpg"
          ],
          "2026-ritual": [
            "./images/xiayuan-program-banner.jpg",
            "./images/s-yt-pic.jpg",
            "./images/s-1.jpg",
            "./images/xiayuan-custom-god-pic.jpg"
          ],
          "2027-prepare": [
            "./images/album-1.jpg",
            "./images/album-2.jpg",
            "./images/fortune-feature-1.jpg",
            "./images/fortune-feature-2.jpg"
          ],
          "2027-ritual": [
            "./images/wealth-loan-step-1.jpg",
            "./images/wealth-loan-step-2.jpg",
            "./images/wealth-loan-step-3.jpg",
            "./images/wealth-loan-step-4.jpg"
          ]
        }
        const galleryOptions = {
          data() {
            return {
              years: Array.from({ length: 4 }, (_, index) => lastGalleryYear - 3 + index),
              types: [{
                  id: "prepare",
                  label: "前置紀錄"
                },
                {
                  id: "ritual",
                  label: "當期儀式紀錄"
                }
              ],
              selectedYear: Math.max(2024, galleryCurrentYear),
              selectedType: "prepare",
              pageSize: media.mobile.matches ? 8 : 12,
              lightboxClosing: false
            }
          },
          computed: {
            galleryType() {
              return this.types.find(type => type.id === this.selectedType)
            },
            galleryKey() {
              return this.selectedYear + "-" + this.selectedType
            },
            photos() {
              return galleryPhotos[this.galleryKey] || []
            },
            pages() {
              const photos = this.photos.length ? this.photos : [null]
              const slots = Array.from({
                length: 20
              }, (_, index) => photos[index % photos.length])
              const pages = []
              for (let start = 0; start < slots.length; start += this.pageSize) {
                pages.push(slots.slice(start, start + this.pageSize))
              }
              return pages
            }
          },
          mounted() {
            this.initCarousel()
            media.mobile.addEventListener("change", this.updatePageSize)
            this.initYearMenu()
          },
          methods: {
            initYearMenu() {
              yearSwiper = new Swiper(this.$refs.yearMenu, {
                slidesPerView: 1,
                grabCursor: true,
                speed: media.reducedMotion.matches ? 0 : 250,
                a11y: { enabled: false },
                breakpoints: {
                  640: { slidesPerView: 3, spaceBetween: 24 }
                },
                on: {
                  init: this.updateYearSlides,
                  slideChange: this.updateYearSlides,
                  resize: swiper => queueMicrotask(() => {
                    this.revealYear(swiper, 0)
                    this.updateYearSlides(swiper)
                  }),
                  touchEnd: swiper => {
                    const first = swiper.activeIndex
                    // Swiper updates the active slide after dispatching touchEnd.
                    queueMicrotask(() => {
                      if (first === swiper.activeIndex) return
                      const selected = this.years.indexOf(this.selectedYear)
                      const start = swiper.activeIndex
                      const end = start + swiper.params.slidesPerView - 1
                      const visibleYear = this.years[Math.min(end, Math.max(start, selected))]
                      this.selectGallery(visibleYear, this.selectedType)
                    })
                  }
                }
              })
              this.revealYear(yearSwiper, 0)
            },
            updateYearSlides(swiper) {
              const end = swiper.activeIndex + swiper.params.slidesPerView
              swiper.slides.forEach((slide, index) => {
                slide.toggleAttribute("inert", index < swiper.activeIndex || index >= end)
              })
            },
            revealYear(swiper, speed = swiper.params.speed) {
              const index = this.years.indexOf(this.selectedYear)
              const first = swiper.activeIndex
              const next = Math.min(index, Math.max(first, index - swiper.params.slidesPerView + 1))
              if (next !== first) swiper.slideTo(next, speed)
            },
            stepYear(direction) {
              const index = this.years.indexOf(this.selectedYear) + direction
              if (this.years[index] !== undefined) this.selectGallery(this.years[index], this.selectedType)
            },
            openLightbox(photo) {
              const dialog = this.$refs.lightbox
              dialog.showModal()
              lightboxSwiper = new Swiper(this.$refs.lightboxCarousel, {
                initialSlide: this.photos.indexOf(photo),
                loop: this.photos.length > 1,
                speed: this.lightboxDuration(),
                simulateTouch: false,
                allowTouchMove: true,
                breakpoints: {
                  640: {
                    allowTouchMove: false
                  }
                }
              })
              dialog.animate([{
                opacity: 0
              }, {
                opacity: 1
              }], this.lightboxDuration())
            },
            closeLightbox() {
              const dialog = this.$refs.lightbox
              if (!dialog.open || this.lightboxClosing) return

              this.lightboxClosing = true
              const animation = dialog.animate([{
                opacity: getComputedStyle(dialog).opacity
              }, {
                opacity: 0
              }], {
                duration: this.lightboxDuration(),
                fill: "forwards"
              })
              animation.onfinish = () => {
                lightboxSwiper.destroy(true, true)
                lightboxSwiper = null
                dialog.close()
                animation.cancel()
                this.lightboxClosing = false
              }
            },
            lightboxDuration() {
              return media.reducedMotion.matches ? 0 : 220
            },
            stepLightbox(direction) {
              if (!lightboxSwiper || this.lightboxClosing) return

              if (direction < 0) lightboxSwiper.slidePrev()
              else lightboxSwiper.slideNext()
            },
            selectGallery(year, type) {
              if (year === this.selectedYear && type === this.selectedType) return

              this.selectedYear = year
              this.selectedType = type
              this.revealYear(yearSwiper)
              this.resetCarousel()
            },
            updatePageSize(event) {
              this.pageSize = event.matches ? 8 : 12
              this.resetCarousel()
            },
            resetCarousel() {
              if (gallerySwiper) gallerySwiper.destroy(true, true)
              gallerySwiper = null
              this.$nextTick(this.initCarousel)
            },
            initCarousel() {
              if (gallerySwiper) return

              gallerySwiper = new Swiper(this.$refs.carousel, {
                slidesPerView: 1,
                spaceBetween: 16,
                keyboard: {
                  enabled: true
                },
                pagination: {
                  el: this.$refs.pagination,
                  clickable: true
                }
              })
            }
          }
        }

        // script.php 載入的是 Vue 2（目前解析為 2.7.16）。
        new Vue(galleryOptions).$mount(galleryElement)
      }

      function initShareCarousel() {
        const shareCarousel = $wealth.find(".wealth-share-area .swiper")[0]
        const shareEmbeds = shareCarousel.querySelectorAll(".share-embed")
        if (shareEmbeds.length < 2) return

        const shareControls = shareCarousel.parentElement.querySelector(".share-controls")

        function getShareWindow(swiper) {
          const slideCount = swiper.slides.length
          const first = Math.min(swiper.activeIndex, Math.max(0, slideCount - swiper.params.slidesPerView))
          const end = Math.min(first + swiper.params.slidesPerView, slideCount)
          // 輪播支援首尾互跳，因此相鄰貼文也包含首尾兩端。
          return { first, end, previous: (first + slideCount - 1) % slideCount, next: end % slideCount }
        }

        function updateShareCarouselState(swiper) {
          const { first, end, previous, next } = getShareWindow(swiper)
          shareControls.hidden = swiper.slides.length <= swiper.params.slidesPerView
          swiper.slides.forEach((slide, index) => {
            const isVisible = index >= first && index < end
            slide.toggleAttribute("inert", !isVisible)

            const frame = slide.querySelector("iframe.instagram-media")
            if (!frame) return

            const shouldPreload = isVisible || index === previous || index === next
            if (!frame.hasAttribute("sandbox")) {
              frame.loading = shouldPreload ? "eager" : "lazy"
              // 允許播放和切圖，限制開新分頁及導覽父頁。
              frame.setAttribute("sandbox", "allow-scripts allow-same-origin")
              frame.src = frame.src
            } else if (shouldPreload && frame.loading !== "eager") {
              // 保留載入過的 iframe，切回時可直接使用。
              frame.loading = "eager"
            }
          })
        }

        const shareSwiper = new Swiper(shareCarousel, {
          slidesPerView: 1,
          spaceBetween: 16,
          // 使用原生捲動，避免移動跨來源 iframe 時先繪出白底。
          cssMode: true,
          autoHeight: true,
          loop: false,
          rewind: true,
          watchOverflow: true,
          breakpoints: {
            640: { slidesPerView: 2 },
            1024: { slidesPerView: 3 },
          },
          pagination: {
            el: shareControls.querySelector(".share-pagination"),
            clickable: true,
            bulletElement: "button",
          },
          a11y: {
            paginationBulletMessage: "前往第 {{index}} 則 Instagram 貼文",
          },
          on: {
            init: updateShareCarouselState,
            slideChange(swiper) {
              updateShareCarouselState(swiper)
              swiper.updateAutoHeight()
            },
            breakpoint: updateShareCarouselState,
          },
        })

        function moveShareWindow(direction) {
          // 以索引切換，避免原生捲動的像素取整讓上一則跳過一張。
          const { first } = getShareWindow(shareSwiper)
          const windowCount = shareSwiper.snapGrid.length
          shareSwiper.slideTo((first + direction + windowCount) % windowCount)
        }

        shareControls.querySelector(".share-prev").addEventListener("click", () => moveShareWindow(-1))
        shareControls.querySelector(".share-next").addEventListener("click", () => moveShareWindow(1))

        let prepaintTimer

        function clearSharePrepaint() {
          window.clearTimeout(prepaintTimer)
          shareCarousel.querySelectorAll('.is-prepainting').forEach(embed => embed.classList.remove('is-prepainting'))
        }

        function scheduleSharePrepaint() {
          clearSharePrepaint()
          prepaintTimer = window.setTimeout(() => {
            if (shareControls.hidden) return
            const { first, end, previous, next } = getShareWindow(shareSwiper)
            const slides = shareSwiper.slides
            // 先在輪播裁切框內繪製相鄰的 iframe，捲動時再回到原位。
            for (const [index, visibleIndex] of [[previous, first], [next, end - 1]]) {
              const embed = shareEmbeds[index]
              if (!embed.querySelector('iframe.instagram-media')) continue
              const offset = slides[visibleIndex].offsetLeft - slides[index].offsetLeft
              embed.style.setProperty('--share-prepaint-offset', `${offset}px`)
              embed.classList.add('is-prepainting')
            }
          }, 160)
        }

        shareControls.addEventListener('click', clearSharePrepaint, { capture: true })
        shareSwiper.wrapperEl.addEventListener('scroll', scheduleSharePrepaint, { passive: true })
        window.addEventListener('resize', scheduleSharePrepaint, { passive: true })

        // Instagram 非同步建立 iframe，套用目前位置對應的載入方式。
        const embedObserver = new MutationObserver(() => {
          updateShareCarouselState(shareSwiper)
          scheduleSharePrepaint()
        })
        shareEmbeds.forEach(embed => embedObserver.observe(embed, { childList: true }))
        scheduleSharePrepaint()

        // Instagram 嵌入內容載入或改變時會調整高度，需同步更新輪播高度。
        const resizeObserver = new ResizeObserver(() => shareSwiper.updateAutoHeight())
        shareEmbeds.forEach((embed) => resizeObserver.observe(embed))
      }

      function initOpeningAnimation() {
        const mbDeco = $wealth.find(".deco-mb-2026")[0]
        // 與 CSS 顯示 .deco-mb-2026 的寬度一致（含 1024px）。
        if (mbDeco && window.matchMedia("(max-width: 64em)").matches) {
          gsap.from(mbDeco, {
            duration: 1.2,
            x: "20vw",
            opacity: 0,
            ease: "power2.out",
            scrollTrigger: {
              trigger: mbDeco,
              start: "top 60%"
            }
          })
        }

        gsap.timeline({
          scrollTrigger: {
            trigger: $wealth.find(".wealth-area-1 .title")[0],
            toggleActions: "play none play none", // 重複觸發
            start: () => media.mobile.matches ? "top 50%" : "top 20%",
            end: "bottom top"
          }
        }).from($wealth.find(".wealth-area-1 .bg-area"), {
          opacity: 0,
          y: 30,
          duration: .6,
          ease: "power2.out"
        }).to($wealth.find(".red-envelope .opened"), {
          opacity: 1,
          duration: .3
        }, 0).to($wealth.find(".red-envelope .money"), {
          opacity: 1,
          y: 0,
          duration: .45
        }, .15)
      }

    })()
  </script>
</body>

</html>
