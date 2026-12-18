import { useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { skillCategories } from '../data/portfolioData';
import { useSiteSettings } from '../context/SiteSettingsContext';
import { Reveal, hoverLift, smoothEase, smoothSpring } from './MotionPrimitives';

export default function Skills() {
  const { skills } = useSiteSettings();
  const [activeCategory, setActiveCategory] = useState('all');

  const visibleSkills =
    activeCategory === 'all'
      ? skills
      : skills.filter((skill) => skill.category === activeCategory);

  return (
    <section id="skills" className="section" style={{ paddingTop: 0 }}>
      <div className="container">
        <Reveal>
          <div className="section-header">
            <div className="section-eyebrow">Tech Stack</div>
            <h2 className="section-title">Technologies I work with</h2>
            <p className="section-subtitle">
              Filter by layer to explore the languages, frameworks, and databases I use to ship web
              applications.
            </p>
          </div>
        </Reveal>

        <div className="filter-bar" role="tablist" aria-label="Filter skills by category">
          {skillCategories.map((category) => {
            const isActive = activeCategory === category.id;
            return (
              <motion.button
                key={category.id}
                type="button"
                role="tab"
                aria-selected={isActive}
                className={`filter-pill ${isActive ? 'active' : ''}`}
                whileHover={{ y: -1 }}
                whileTap={{ scale: 0.95 }}
                onClick={() => setActiveCategory(category.id)}
              >
                {isActive && (
                  <motion.span
                    layoutId="skills-active-pill"
                    className="filter-pill-bg"
                    transition={smoothSpring}
                  />
                )}
                <span className="filter-pill-label">{category.label}</span>
              </motion.button>
            );
          })}
        </div>

        <motion.div layout="position" className="skills-grid">
          <AnimatePresence mode="popLayout">
            {visibleSkills.map((skill) => (
              <motion.article
                key={skill.name}
                layout="position"
                initial={{ opacity: 0, scale: 0.96, y: 12 }}
                animate={{ opacity: 1, scale: 1, y: 0 }}
                exit={{ opacity: 0, scale: 0.95, y: -8 }}
                transition={{ duration: 0.42, ease: smoothEase }}
                whileHover={hoverLift}
                className="card skill-card"
              >
                <div className="skill-top">
                  <div className="skill-name-wrap">
                    <span
                      className="skill-swatch"
                      style={{ backgroundColor: skill.color }}
                      aria-hidden="true"
                    />
                    <h3 className="skill-name">{skill.name}</h3>
                  </div>
                  <span className="skill-badge">{skill.level}</span>
                </div>
                <p className="skill-summary">{skill.summary}</p>
              </motion.article>
            ))}
          </AnimatePresence>
        </motion.div>
      </div>
    </section>
  );
}
