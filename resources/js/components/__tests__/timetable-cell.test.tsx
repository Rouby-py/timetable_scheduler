import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import TimetableCell from '../timetable-cell';

describe('TimetableCell', () => {
    it('renders Available placeholder when slot has no courses', () => {
        render(<TimetableCell courses={[]} />);
        expect(screen.getByText('Available')).toBeInTheDocument();
    });

    it('renders course, session type, room, and instructor details', () => {
        render(
            <TimetableCell
                courses={[
                    {
                        courseId: 'CSC111',
                        type: 'Lecture',
                        roomId: 'B07.G.01',
                        instructorId: 'PROF01',
                    },
                ]}
            />,
        );

        expect(screen.getByText('CSC111')).toBeInTheDocument();
        expect(screen.getByText('Lecture')).toBeInTheDocument();
        expect(screen.getByText('B07.G.01')).toBeInTheDocument();
        expect(screen.getByText('PROF01')).toBeInTheDocument();
    });

    it('omits instructor row when instructorId is null', () => {
        render(
            <TimetableCell
                courses={[
                    {
                        courseId: 'MTH111',
                        type: 'Tutorial',
                        roomId: 'B07.F1.01',
                        instructorId: null,
                    },
                ]}
            />,
        );

        expect(screen.getByText('MTH111')).toBeInTheDocument();
        expect(screen.getByText('Tutorial')).toBeInTheDocument();
        expect(screen.getByText('B07.F1.01')).toBeInTheDocument();
        expect(screen.queryByText(/PROF|AP/)).not.toBeInTheDocument();
    });
});
