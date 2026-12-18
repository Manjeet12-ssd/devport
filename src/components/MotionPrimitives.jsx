import { motion } from 'framer-motion';

export const smoothEase = [0.16, 1, 0.3, 1];

export const smoothSpring = {
  type: 'spring',
  stiffness: 170,
  damping: 24,
  mass: 0.8,
};

export const hoverLift = {
  y: -5,
  scale: 1.01,
  transition: { type: 'spring', stiffness: 280, damping: 22 },
};

export const buttonMotion = {
  whileHover: { y: -2, scale: 1.02 },
  whileTap: { scale: 0.95, y: 0 },
  transition: { type: 'spring', stiffness: 360, damping: 20 },
};

export function Reveal({ children, delay = 0, y = 20, className = '' }) {
  return (
    <motion.div
      className={className}
      initial={{ opacity: 0, y }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true, amount: 0.12 }}
      transition={{ duration: 0.68, delay, ease: smoothEase }}
    >
      {children}
    </motion.div>
  );
}

export function PageTransition({ children }) {
  return (
    <motion.div
      initial={{ opacity: 0, y: 14 }}
      animate={{ opacity: 1, y: 0 }}
      exit={{ opacity: 0, y: -10 }}
      transition={{ duration: 0.42, ease: smoothEase }}
    >
      {children}
    </motion.div>
  );
}
