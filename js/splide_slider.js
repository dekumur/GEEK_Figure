document.addEventListener('DOMContentLoaded', function () {
  new Splide('.hero-slider', {
    type: 'loop',
    perPage: 1,
    autoplay: false,
    arrows: true,
    pagination: true,
    speed: 600,
  }).mount();
});