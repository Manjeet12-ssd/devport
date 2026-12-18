import { PageTransition } from '../components/MotionPrimitives';
import Projects from '../components/Projects';

export default function ProjectsPage() {
  return (
    <PageTransition>
      <div className="page-section">
        <Projects />
      </div>
    </PageTransition>
  );
}
