import { PageTransition } from '../components/MotionPrimitives';
import Skills from '../components/Skills';

export default function SkillsPage() {
  return (
    <PageTransition>
      <div className="page-section">
        <Skills />
      </div>
    </PageTransition>
  );
}
