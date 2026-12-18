import { createContext, useContext, useEffect, useMemo, useState } from 'react';
import {
  profile,
  projects as defaultProjects,
  skills as defaultSkills,
} from '../data/portfolioData';

export const apiBase =
  typeof window !== 'undefined' && window.location.pathname.includes('/dist')
    ? '../api'
    : './api';

const CACHE_KEY = 'devport-site-cache-v1';

const defaultState = {
  settings: {
    ...profile,
    defaultTheme: 'dark',
    showParticles: true,
    showHeroStats: true,
    contactEnabled: true,
  },
  skills: defaultSkills,
  projects: defaultProjects,
};

function readCachedState() {
  if (typeof window === 'undefined') return defaultState;
  try {
    const raw = localStorage.getItem(CACHE_KEY);
    if (!raw) return defaultState;
    const parsed = JSON.parse(raw);
    if (!parsed || typeof parsed !== 'object') return defaultState;
    return {
      settings: { ...defaultState.settings, ...(parsed.settings || {}) },
      skills: Array.isArray(parsed.skills) && parsed.skills.length > 0 ? parsed.skills : defaultSkills,
      projects:
        Array.isArray(parsed.projects) && parsed.projects.length > 0
          ? parsed.projects
          : defaultProjects,
    };
  } catch {
    return defaultState;
  }
}

const SiteSettingsContext = createContext({
  ...defaultState,
  loaded: false,
});

export function SiteSettingsProvider({ children }) {
  const [state, setState] = useState(readCachedState);
  const [loaded, setLoaded] = useState(false);

  useEffect(() => {
    let active = true;

    fetch(`${apiBase}/settings.php`, {
      credentials: 'same-origin',
      cache: 'no-cache',
    })
      .then((res) => (res.status === 200 ? res.json() : null))
      .then((payload) => {
        if (!active || !payload?.ok) return;

        const nextState = {
          settings: { ...defaultState.settings, ...(payload.settings || {}) },
          skills:
            Array.isArray(payload.skills) && payload.skills.length > 0
              ? payload.skills
              : defaultSkills,
          projects:
            Array.isArray(payload.projects) && payload.projects.length > 0
              ? payload.projects
              : defaultProjects,
        };

        try {
          const serialized = JSON.stringify(nextState);
          if (localStorage.getItem(CACHE_KEY) !== serialized) {
            localStorage.setItem(CACHE_KEY, serialized);
            setState(nextState);
          }
        } catch {
          setState(nextState);
        }
      })
      .catch(() => {
        // Fallback smoothly to cached/static defaults
      })
      .finally(() => {
        if (active) setLoaded(true);
      });

    return () => {
      active = false;
    };
  }, []);

  const value = useMemo(
    () => ({
      settings: state.settings,
      skills: state.skills,
      projects: state.projects,
      loaded,
    }),
    [state, loaded]
  );

  return <SiteSettingsContext.Provider value={value}>{children}</SiteSettingsContext.Provider>;
}

export function useSiteSettings() {
  return useContext(SiteSettingsContext);
}
