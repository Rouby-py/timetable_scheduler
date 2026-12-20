import { act, renderHook, waitFor } from '@testing-library/react';
import { delay, http, HttpResponse } from 'msw';
import { describe, expect, it } from 'vitest';
import { server } from '@/test/msw-server';
import {
    ComputationStatus,
    type TimetableData,
    useTimetable,
} from '../use-timetable';

const validPayload: TimetableData = {
    success: true,
    message: 'Timetable generated successfully',
    execution_time: '0.12s',
    statistics: {
        backtracks: 0,
        consistency_checks: 30,
        forward_checks: 30,
    },
    assignments: 1,
    data: {
        CSC111: {
            Lecture: {
                slot: 'Sunday-09:00-10:30',
                room_id: 'B07.G.01',
                instructor_id: 'PROF01',
            },
        },
    },
};

describe('useTimetable state transitions (ST1–ST9)', () => {
    it('ST1 & ST2: transitions computing -> completed on successful generateTimetable()', async () => {
        server.use(
            http.get('*/getAssignment', () => HttpResponse.json(validPayload)),
            http.get('*/generate-timetable', async () => {
                await delay(30);
                return HttpResponse.json({
                    ...validPayload,
                    execution_time: '0.25s',
                });
            }),
        );

        const { result } = renderHook(() => useTimetable());
        await waitFor(() =>
            expect(result.current.computationStatus).toBe(
                ComputationStatus.COMPLETED,
            ),
        );

        act(() => {
            void result.current.generateTimetable();
        });

        expect(result.current.computationStatus).toBe(
            ComputationStatus.COMPUTING,
        );
        expect(result.current.loading).toBe(true);
        expect(result.current.error).toBeNull();

        await waitFor(() =>
            expect(result.current.computationStatus).toBe(
                ComputationStatus.COMPLETED,
            ),
        );

        expect(result.current.loading).toBe(false);
        expect(result.current.timetableData?.execution_time).toBe('0.25s');
        expect(localStorage.getItem('timetableData')).toContain('0.25s');
    });

    it('ST3: transitions computing -> error on HTTP 500 failure', async () => {
        server.use(
            http.get('*/getAssignment', () =>
                HttpResponse.json(validPayload),
            ),
            http.get('*/generate-timetable', () =>
                HttpResponse.json({ message: 'Server error' }, { status: 500 }),
            ),
        );

        const { result } = renderHook(() => useTimetable());
        await waitFor(() =>
            expect(result.current.computationStatus).toBe(
                ComputationStatus.COMPLETED,
            ),
        );

        await act(async () => {
            await result.current.generateTimetable();
        });

        expect(result.current.computationStatus).toBe(ComputationStatus.ERROR);
        expect(result.current.loading).toBe(false);
        expect(result.current.error).toMatch(/failed to generate/i);
    });

    it('ST4: recovers from error -> computing -> completed on retry', async () => {
        let attempts = 0;
        server.use(
            http.get('*/getAssignment', () =>
                new HttpResponse(null, { status: 500 }),
            ),
            http.get('*/generate-timetable', () => {
                attempts += 1;
                if (attempts === 1) {
                    return HttpResponse.json(
                        { message: 'Boom' },
                        { status: 500 },
                    );
                }
                return HttpResponse.json(validPayload);
            }),
        );

        const { result } = renderHook(() => useTimetable());
        await waitFor(() =>
            expect(result.current.computationStatus).toBe(
                ComputationStatus.ERROR,
            ),
        );

        await act(async () => {
            await result.current.generateTimetable();
        });
        expect(result.current.computationStatus).toBe(ComputationStatus.ERROR);

        await act(async () => {
            await result.current.generateTimetable();
        });
        expect(result.current.computationStatus).toBe(
            ComputationStatus.COMPLETED,
        );
        expect(result.current.error).toBeNull();
    });

    it('ST6: allows re-generating from completed -> computing -> completed', async () => {
        server.use(
            http.get('*/getAssignment', () => HttpResponse.json(validPayload)),
            http.get('*/generate-timetable', () =>
                HttpResponse.json({
                    ...validPayload,
                    execution_time: '0.99s',
                }),
            ),
        );

        const { result } = renderHook(() => useTimetable());
        await waitFor(() =>
            expect(result.current.timetableData?.execution_time).toBe('0.12s'),
        );

        await act(async () => {
            await result.current.generateTimetable();
        });

        expect(result.current.computationStatus).toBe(
            ComputationStatus.COMPLETED,
        );
        expect(result.current.timetableData?.execution_time).toBe('0.99s');
    });

    it('ST7: hydrates cached payload from localStorage and preserves original timestamp', async () => {
        const oldTimestamp = '2025-01-01T10:00:00.000Z';
        localStorage.setItem('timetableData', JSON.stringify(validPayload));
        localStorage.setItem('timetableLastComputed', oldTimestamp);

        const { result } = renderHook(() => useTimetable());

        await waitFor(() =>
            expect(result.current.computationStatus).toBe(
                ComputationStatus.COMPLETED,
            ),
        );

        expect(result.current.timetableData?.data.CSC111.Lecture.room_id).toBe(
            'B07.G.01',
        );
        expect(result.current.lastComputedAt?.toISOString()).toBe(oldTimestamp);
        expect(localStorage.getItem('timetableLastComputed')).toBe(
            oldTimestamp,
        );
    });

    it('ST8: falls back to fetchTimetable when localStorage contains corrupt JSON', async () => {
        localStorage.setItem('timetableData', '{not-valid-json');
        server.use(
            http.get('*/getAssignment', () => HttpResponse.json(validPayload)),
        );

        const { result } = renderHook(() => useTimetable());

        await waitFor(() =>
            expect(result.current.computationStatus).toBe(
                ComputationStatus.COMPLETED,
            ),
        );

        expect(result.current.timetableData?.success).toBe(true);
    });

    it('ST9: does not cache empty or failed responses in localStorage', async () => {
        server.use(
            http.get('*/getAssignment', () => HttpResponse.json([])),
        );

        const { result } = renderHook(() => useTimetable());

        await waitFor(() => expect(result.current.loading).toBe(false));

        expect(localStorage.getItem('timetableData')).toBeNull();
    });
});
