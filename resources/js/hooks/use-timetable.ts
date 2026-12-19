import { useState, useEffect, useCallback } from 'react';
import axios from 'axios';

export interface TimetableData {
  success: boolean;
  message: string;
  execution_time: string;
  statistics: {
    backtracks: number;
    consistency_checks: number;
    forward_checks: number;
  };
  assignments: number;
  data: {
    [courseId: string]: {
      [type: string]: {
        slot: string;
        room_id: string;
        instructor_id: string | null;
      };
    };
  };
}

export enum ComputationStatus {
  IDLE = 'idle',
  COMPUTING = 'computing',
  COMPLETED = 'completed',
  ERROR = 'error'
}

const CACHE_KEY = 'timetableData';
const CACHE_TIMESTAMP_KEY = 'timetableLastComputed';

/**
 * A payload is cacheable only when it is a successful, non-empty timetable.
 * This prevents caching `[]`, `success: false` or failed requests (ST9).
 */
function isCacheableTimetable(payload: unknown): payload is TimetableData {
  if (!payload || typeof payload !== 'object' || Array.isArray(payload)) {
    return false;
  }

  const candidate = payload as Partial<TimetableData>;

  return (
    candidate.success === true &&
    !!candidate.data &&
    typeof candidate.data === 'object' &&
    Object.keys(candidate.data).length > 0
  );
}

export function useTimetable() {
  const [timetableData, setTimetableData] = useState<TimetableData | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [computationStatus, setComputationStatus] = useState<ComputationStatus>(ComputationStatus.IDLE);
  const [lastComputedAt, setLastComputedAt] = useState<Date | null>(null);

  const cacheTimetable = useCallback((payload: TimetableData) => {
    if (!isCacheableTimetable(payload)) {
      return;
    }

    const now = new Date();
    localStorage.setItem(CACHE_KEY, JSON.stringify(payload));
    localStorage.setItem(CACHE_TIMESTAMP_KEY, now.toISOString());
    setLastComputedAt(now);
  }, []);

  // Load cached data from localStorage on initial load. Hydration must not
  // overwrite the stored timestamp (ST7).
  useEffect(() => {
    const cachedData = localStorage.getItem(CACHE_KEY);
    const cachedTimestamp = localStorage.getItem(CACHE_TIMESTAMP_KEY);

    if (cachedData) {
      try {
        const parsedData = JSON.parse(cachedData);
        setTimetableData(parsedData);

        if (cachedTimestamp) {
          setLastComputedAt(new Date(cachedTimestamp));
        }

        setComputationStatus(ComputationStatus.COMPLETED);
      } catch (err) {
        console.error('Failed to parse cached timetable data', err);
        localStorage.removeItem(CACHE_KEY);
        // If cache is corrupted, fetch fresh data
        void fetchTimetable();
      }
    } else {
      void fetchTimetable();
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const fetchTimetable = async () => {
    setLoading(true);
    setError(null);
    setComputationStatus(ComputationStatus.COMPUTING);

    try {
      const response = await axios.get('/getAssignment');
      setTimetableData(response.data);
      if (isCacheableTimetable(response.data)) {
        cacheTimetable(response.data);
      }
      setComputationStatus(ComputationStatus.COMPLETED);
    } catch (err) {
      setError('Failed to load timetable data. Please try again.');
      setComputationStatus(ComputationStatus.ERROR);
      console.error(err);
    } finally {
      setLoading(false);
    }
  };

  const generateTimetable = async () => {
    setLoading(true);
    setError(null);
    setComputationStatus(ComputationStatus.COMPUTING);

    try {
      const response = await axios.get('/generate-timetable');
      setTimetableData(response.data);
      if (isCacheableTimetable(response.data)) {
        cacheTimetable(response.data);
      }
      setComputationStatus(ComputationStatus.COMPLETED);
    } catch (err) {
      setError('Failed to generate timetable. Please try again.');
      setComputationStatus(ComputationStatus.ERROR);
      console.error(err);
    } finally {
      setLoading(false);
    }
  };

  return {
    timetableData,
    loading,
    error,
    computationStatus,
    lastComputedAt,
    fetchTimetable,
    generateTimetable
  };
}
