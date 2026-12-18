let activeScrollRaf = null;

function easeInOutCubic(t) {
  return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
}

export function smoothScrollTo(targetId) {
  if (activeScrollRaf !== null) {
    cancelAnimationFrame(activeScrollRaf);
    activeScrollRaf = null;
  }

  let targetY = 0;
  if (targetId && targetId !== '#top' && targetId !== 'top') {
    const cleanId = targetId.startsWith('#') ? targetId.slice(1) : targetId;
    const element = document.getElementById(cleanId);
    if (!element) return;

    const navOffset = 82;
    targetY = Math.max(0, element.getBoundingClientRect().top + window.scrollY - navOffset);
  }

  const prefersReducedMotion =
    typeof window !== 'undefined' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (prefersReducedMotion) {
    window.scrollTo(0, targetY);
    return;
  }

  const startY = window.scrollY;
  const distance = targetY - startY;
  if (Math.abs(distance) < 2) {
    window.scrollTo(0, targetY);
    return;
  }

  const duration = Math.min(820, Math.max(420, Math.abs(distance) * 0.45));
  const startTime = performance.now();

  const step = (now) => {
    const elapsed = now - startTime;
    const progress = Math.min(1, elapsed / duration);
    const eased = easeInOutCubic(progress);

    window.scrollTo(0, startY + distance * eased);

    if (progress < 1) {
      activeScrollRaf = requestAnimationFrame(step);
    } else {
      activeScrollRaf = null;
    }
  };

  activeScrollRaf = requestAnimationFrame(step);
}
