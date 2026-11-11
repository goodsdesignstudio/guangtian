<!DOCTYPE html>

<html>

<head>

	<?php include 'html_head.php'; ?>

</head>



<body>

	<?php include 'topmenu.php'; ?>



	<div class="donate-head-area">

		<div class="head">
			<img src="images/donate-head.svg" class="show-for-large">
			<img src="images/donate-head-mobile.svg" class="hide-for-large">
		</div>

		<div class="deco-bot"><img src="images/lamp-head-bot-white.svg"></div>

		<?php
		$imgList = [
			"images/history-pic-3.jpg",
			"images/index-intro-pic.jpg",
			"images/history-pic-1.jpg",
		];
		if (count($imgList) === 2) {
			$imgList = array_merge($imgList, $imgList);
		}
		if ($imgList):
		?>
			<div class="head-swiper swiper" aria-hidden="true">
				<div class="swiper-wrapper">
					<?php foreach ($imgList as $image): ?>
						<div class="swiper-slide">
							<img src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" alt="" draggable="false">
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>

	</div>



	<section class="donateWrap">

		<div class="head-area">

			<img src="images/donate-recent-head.svg" class="show-for-large">

			<img src="images/donate-recent-head-mobile.svg" class="hide-for-large">

		</div>



		<ul class="donateList">

			<li><a href="donate_detail.php">

					<div class="pic"><img src="images/donate-1.jpg"></div>

					<div class="title">歲次癸卯-農民曆助印</div>

					<div class="content">台中廣天宮在農曆新年之際，財神爺大發慈悲，與全台灣所有信眾結緣...</div>

					<div class="last-area">

						<div class="bar-area">

							<div class="bar"></div>

						</div>

						<div class="day-area flex-container align-justify align-middle">

							<div class="day">剩餘 <span>67</span> 天</div>

							<div class="progress">進度 <span>70</span> %</div>

						</div>

					</div>

					<div class="more">

						<div class="bg">

							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">

								<path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z" />

							</svg>

						</div>

						<div class="text">觀看更多</div>

					</div>

				</a></li>

			<li><a href="donate_detail.php">

					<div class="pic"><img src="images/donate-2.jpg"></div>

					<div class="title">紅菱捐獻</div>

					<div class="content">道教尊稱天官大帝為「上元賜福天官紫微大帝」，主掌賜與福分，每年天官大帝......</div>

					<div class="last-area">

						<div class="bar-area">

							<div class="bar"></div>

						</div>

						<div class="day-area flex-container align-justify align-middle">

							<div class="day">剩餘 <span>67</span> 天</div>

							<div class="progress">進度 <span>70</span> %</div>

						</div>

					</div>

					<div class="more">

						<div class="bg">

							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">

								<path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z" />

							</svg>

						</div>

						<div class="text">觀看更多</div>

					</div>

				</a></li>

			<li><a href="donate_detail.php">

					<div class="pic"><img src="images/donate-3.jpg"></div>

					<div class="title">六月-尺香捐獻</div>

					<div class="content">農曆三月十五日是金龍如意玄壇真君財神爺趙公明的聖誕千秋，也是民間俗稱的「求財日」</div>

					<div class="last-area">

						<div class="bar-area">

							<div class="bar"></div>

						</div>

						<div class="day-area flex-container align-justify align-middle">

							<div class="day">剩餘 <span>67</span> 天</div>

							<div class="progress">進度 <span>70</span> %</div>

						</div>

					</div>

					<div class="more">

						<div class="bg">

							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">

								<path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z" />

							</svg>

						</div>

						<div class="text">觀看更多</div>

					</div>

				</a></li>

		</ul>

	</section>



	<section class="other-donateWrap">

		<div class="head-area">

			<img src="images/other-donate-head.svg" class="show-for-large">

			<img src="images/other-donate-head-mobile.svg" class="hide-for-large">

		</div>



		<ul class="other-donateList">

			<li class="is-over"><a href="donate_detail.php">

					<div class="pic-area">

						<div class="pic"><img src="images/donate-1.jpg"></div>

						<div class="hover-area"><img src="images/isover-hover.svg"></div>

					</div>

					<div class="title">歲次癸卯-農民曆助印</div>

					<div class="content">台中廣天宮在農曆新年之際，財神爺大發慈悲，與全台灣所有信眾結緣...</div>

					<div class="last-area">

						<div class="bar-area">

							<div class="bar"></div>

						</div>

						<div class="day-area flex-container align-justify align-middle">

							<div class="day"><img src="images/isover.svg"></div>

							<div class="progress">進度 <span>70</span> %</div>

						</div>

					</div>

					<div class="more">

						<div class="bg">

							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">

								<path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z" />

							</svg>

						</div>

						<div class="text">觀看更多</div>

					</div>

				</a></li>

			<li class="is-over"><a href="donate_detail.php">

					<div class="pic-area">

						<div class="pic"><img src="images/donate-2.jpg"></div>

						<div class="hover-area"><img src="images/isover-hover.svg"></div>

					</div>

					<div class="title">月老聖誕</div>

					<div class="content">台中廣天宮在農曆新年之際，財神爺大發慈悲，與全台灣所有信眾結緣...</div>

					<div class="last-area">

						<div class="bar-area">

							<div class="bar"></div>

						</div>

						<div class="day-area flex-container align-justify align-middle">

							<div class="day"><img src="images/isover.svg"></div>

							<div class="progress">進度 <span>70</span> %</div>

						</div>

					</div>

					<div class="more">

						<div class="bg">

							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">

								<path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z" />

							</svg>

						</div>

						<div class="text">觀看更多</div>

					</div>

				</a></li>

			<li><a href="donate_detail.php">

					<div class="pic-area">

						<div class="pic"><img src="images/donate-3.jpg"></div>

						<div class="hover-area"><img src="images/isover-hover.svg"></div>

					</div>

					<div class="title">下元節</div>

					<div class="content">台中廣天宮在農曆新年之際，財神爺大發慈悲，與全台灣所有信眾結緣...</div>

					<div class="last-area">

						<div class="bar-area">

							<div class="bar"></div>

						</div>

						<div class="day-area flex-container align-justify align-middle">

							<div class="day">剩餘 <span>67</span> 天</div>

							<div class="progress">進度 <span>70</span> %</div>

						</div>

					</div>

					<div class="more">

						<div class="bg">

							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">

								<path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z" />

							</svg>

						</div>

						<div class="text">觀看更多</div>

					</div>

				</a></li>

			<li class="is-over"><a href="donate_detail.php">

					<div class="pic-area">

						<div class="pic"><img src="images/donate-1.jpg"></div>

						<div class="hover-area"><img src="images/isover-hover.svg"></div>

					</div>

					<div class="title">歲次癸卯-農民曆助印</div>

					<div class="content">台中廣天宮在農曆新年之際，財神爺大發慈悲，與全台灣所有信眾結緣...</div>

					<div class="last-area">

						<div class="bar-area">

							<div class="bar"></div>

						</div>

						<div class="day-area flex-container align-justify align-middle">

							<div class="day"><img src="images/isover.svg"></div>

							<div class="progress">進度 <span>70</span> %</div>

						</div>

					</div>

					<div class="more">

						<div class="bg">

							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">

								<path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z" />

							</svg>

						</div>

						<div class="text">觀看更多</div>

					</div>

				</a></li>

			<li class="is-over"><a href="donate_detail.php">

					<div class="pic-area">

						<div class="pic"><img src="images/donate-2.jpg"></div>

						<div class="hover-area"><img src="images/isover-hover.svg"></div>

					</div>

					<div class="title">月老聖誕</div>

					<div class="content">台中廣天宮在農曆新年之際，財神爺大發慈悲，與全台灣所有信眾結緣...</div>

					<div class="last-area">

						<div class="bar-area">

							<div class="bar"></div>

						</div>

						<div class="day-area flex-container align-justify align-middle">

							<div class="day"><img src="images/isover.svg"></div>

							<div class="progress">進度 <span>70</span> %</div>

						</div>

					</div>

					<div class="more">

						<div class="bg">

							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">

								<path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z" />

							</svg>

						</div>

						<div class="text">觀看更多</div>

					</div>

				</a></li>

			<li class="is-over"><a href="donate_detail.php">

					<div class="pic-area">

						<div class="pic"><img src="images/donate-3.jpg"></div>

						<div class="hover-area"><img src="images/isover-hover.svg"></div>

					</div>

					<div class="title">下元節</div>

					<div class="content">台中廣天宮在農曆新年之際，財神爺大發慈悲，與全台灣所有信眾結緣...</div>

					<div class="last-area">

						<div class="bar-area">

							<div class="bar"></div>

						</div>

						<div class="day-area flex-container align-justify align-middle">

							<div class="day"><img src="images/isover.svg"></div>

							<div class="progress">進度 <span>70</span> %</div>

						</div>

					</div>

					<div class="more">

						<div class="bg">

							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">

								<path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z" />

							</svg>

						</div>

						<div class="text">觀看更多</div>

					</div>

				</a></li>

		</ul>



		<div class="news-pager">

			<a href="javascript:;" class="prev"><img src="images/news-pager-prev.svg"></a>

			<a href="javascript:;" class="current"></a>

			<a href="javascript:;"></a>

			<a href="javascript:;"></a>

			<a href="javascript:;"></a>

			<a href="javascript:;" class="next"><img src="images/news-pager-next.svg"></a>

		</div>

	</section>



	<?php include 'footer.php'; ?>

</body>



<?php include 'script.php'; ?>

<script>
	if (typeof Swiper === 'function') {
		const headSwiper = document.querySelector('.donate-head-area .head-swiper');
		if (headSwiper) {
			new Swiper(headSwiper, {
				slidesPerView: 1,
				loop: true,
				simulateTouch: true,
				grabCursor: true,
				direction: 'horizontal',
				autoplay: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : {
					delay: 4000,
					disableOnInteraction: false,
				},
			});
		}
	}
</script>

</html>
