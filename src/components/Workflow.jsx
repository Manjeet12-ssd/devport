import { motion } from 'framer-motion';
import { services } from '../data/portfolioData';
import { Reveal, hoverLift, smoothEase } from './MotionPrimitives';

export default function Workflow() {
  return (
    <section id="workflow" className="section">
      <div className="container">
        <Reveal>
          <div className="section-header">
            <div className="section-eyebrow">How I Work</div>
            <h2 className="section-title">From idea to deployed web app</h2>
            <p className="section-subtitle">
              A straightforward, dependable process for building new applications or upgrading
              existing systems.
            </p>
          </div>
        </Reveal>

        <div className="services-grid">
          {services.map((service, idx) => (
            <motion.article
              key={service.step}
              className="card"
              initial={{ opacity: 0, y: 18 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true, amount: 0.16 }}
              transition={{ duration: 0.65, delay: idx * 0.08, ease: smoothEase }}
              whileHover={hoverLift}
            >
              <div className="service-step">{service.step}</div>
              <h3 className="service-title">{service.title}</h3>
              <p className="service-desc">{service.description}</p>
            </motion.article>
          ))}
        </div>
      </div>
    </section>
  );
}
