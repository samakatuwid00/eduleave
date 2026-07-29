/*
 * Page loader.
 *
 * Extracted verbatim from the <script> block that used to live inside
 * resources/views/admin/loader.blade.php. Behaviour is unchanged: the overlay
 * hides on `load`, which waits for every image, font and iframe on the page.
 *
 * That timing is deliberately left alone here so this extraction is a pure file
 * move with no behavioural diff to review.
 */

// Hide loader when the page has fully loaded
window.addEventListener('load', () => {
  document.querySelector('.loader').style.display = 'none';
});
