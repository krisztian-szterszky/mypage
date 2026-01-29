const backToTop = document.querySelector(".back-to-top");
const header = document.querySelector(".site-header");

const toggleBackToTop = () => {
  if (window.scrollY > 320) {
    backToTop.classList.add("visible");
  } else {
    backToTop.classList.remove("visible");
  }
};

const smoothScroll = (target) => {
  const element = document.querySelector(target);
  if (!element) return;
  const headerOffset = header.offsetHeight + 10;
  const elementPosition = element.getBoundingClientRect().top + window.scrollY;
  const offsetPosition = elementPosition - headerOffset;
  window.scrollTo({ top: offsetPosition, behavior: "smooth" });
};

document.addEventListener("click", (event) => {
  const link = event.target.closest('a[href^="#"]');
  if (!link) return;
  const href = link.getAttribute("href");
  if (href === "#") return;
  event.preventDefault();
  smoothScroll(href);
});

backToTop.addEventListener("click", () => smoothScroll("body"));

window.addEventListener("scroll", toggleBackToTop);
toggleBackToTop();
