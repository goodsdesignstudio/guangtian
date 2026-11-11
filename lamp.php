<!DOCTYPE html>
<html>
<head>
	<?php include 'html_head.php'; ?>
</head>

<body>
	<?php include 'topmenu.php'; ?>

	<div class="lamp-head-area">
		<div class="head">
			<img src="images/lamp-head.svg" class="show-for-large">
			<img src="images/lamp-head-mobile.svg" class="hide-for-large">
		</div>
		<div class="deco-bot"><img src="images/lamp-head-bot-white.svg"></div>
		<?php
		$imgList = [
			"images/lamp-1.jpg",
			"images/lamp-2.jpg",
			"images/lamp-3.jpg",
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

	<div class="lampWrap">
		<div class="head">
			<img src="images/lamplist-head.svg" class="show-for-large">
			<img src="images/lamplist-head-mobile.svg" class="hide-for-large">
		</div>

		<ul class="lampList">
			<li><a href="lamp_detail.php">
				<div class="pic"><img src="images/lamp-1.jpg"></div>
				<div class="title">農曆新年－安奉太歲</div>
				<div class="more-area grid-x align-middle">
					<div class="price cell large-auto"><b>200</b> /每份</div>
					<div class="more">
						<div class="bg">
							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">
							  <path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z"/>
							</svg>
						</div>
						<div class="text">觀看更多</div>
					</div>
				</div>
			</a></li>
			<li><a href="lamp_detail.php">
				<div class="pic"><img src="images/lamp-2.jpg"></div>
				<div class="title">農曆新年－安奉年度斗燈-平安財利斗</div>
				<div class="more-area grid-x align-middle">
					<div class="price cell large-auto"><b>6000</b> /每份</div>
					<div class="more">
						<div class="bg">
							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">
							  <path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z"/>
							</svg>
						</div>
						<div class="text">觀看更多</div>
					</div>
				</div>
			</a></li>
			<li><a href="lamp_detail.php">
				<div class="pic"><img src="images/lamp-3.jpg"></div>
				<div class="title">農曆新年－安奉年度斗燈-光明燈</div>
				<div class="more-area grid-x align-middle">
					<div class="price cell large-auto"><b>600</b> /每份</div>
					<div class="more">
						<div class="bg">
							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">
							  <path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z"/>
							</svg>
						</div>
						<div class="text">觀看更多</div>
					</div>
				</div>
			</a></li>
			<li><a href="lamp_detail.php">
				<div class="pic"><img src="images/lamp-2.jpg"></div>
				<div class="title">農曆新年－安奉年度斗燈-平安財利斗</div>
				<div class="more-area grid-x align-middle">
					<div class="price cell large-auto"><b>6000</b> /每份</div>
					<div class="more">
						<div class="bg">
							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">
							  <path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z"/>
							</svg>
						</div>
						<div class="text">觀看更多</div>
					</div>
				</div>
			</a></li>
			<li><a href="lamp_detail.php">
				<div class="pic"><img src="images/lamp-1.jpg"></div>
				<div class="title">農曆新年－安奉太歲</div>
				<div class="more-area grid-x align-middle">
					<div class="price cell large-auto"><b>200</b> /每份</div>
					<div class="more">
						<div class="bg">
							<svg xmlns="http://www.w3.org/2000/svg" width="134.25" height="41.82" viewBox="0 0 134.25 41.82">
							  <path class="cls-1" d="M116.08,41.82l18.17-16.39a6.4,6.4,0,0,1,0-9L116.08,0H18.17L0,16.39a6.4,6.4,0,0,1,0,9L18.17,41.82Z"/>
							</svg>
						</div>
						<div class="text">觀看更多</div>
					</div>
				</div>
			</a></li>
		</ul>
	</div>

	<?php include 'footer.php'; ?>
</body>

<?php include 'script.php'; ?>

<script>
	if (typeof Swiper === 'function') {
		const headSwiper = document.querySelector('.lamp-head-area .head-swiper');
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