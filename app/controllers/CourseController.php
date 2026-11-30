<?php
class CourseController
{
    public function index(): void
    {
        require_permission('courses.manage');
        view('courses/index', ['title' => 'Courses', 'courses' => Course::all()]);
    }

    public function create(): void
    {
        require_permission('courses.manage');
        view('courses/form', ['title' => 'Add Course', 'course' => null]);
    }

    public function edit(): void
    {
        require_permission('courses.manage');
        $c = Course::find((int)($_GET['id'] ?? 0));
        if (!$c) {
            not_found();
        }
        view('courses/form', ['title' => 'Edit Course', 'course' => $c]);
    }

    public function save(): void
    {
        require_permission('courses.manage');
        if (!is_post()) {
            not_found();
        }
        $id = (int)post('id');
        $d = [
            'title' => self::clean((string)post('title')), 'duration' => post('duration'),
            'start_date' => post('start_date'), 'end_date' => post('end_date'),
            'batch' => self::clean((string)post('batch')),
        ];
        if ($d['title'] === '') {
            flash_set('error', 'Course title is required.');
            $id ? redirect('courses/edit', ['id' => $id]) : redirect('courses/create');
        }
        // Start and end dates are printed on the certificate, and the duplicate rule uses the start date
        if ($d['start_date'] === '' || $d['end_date'] === '') {
            flash_set('error', 'Start date and end date are required.');
            $id ? redirect('courses/edit', ['id' => $id]) : redirect('courses/create');
        }
        if ($d['end_date'] < $d['start_date']) {
            flash_set('error', 'End date cannot be before the start date.');
            $id ? redirect('courses/edit', ['id' => $id]) : redirect('courses/create');
        }

        // The database has a UNIQUE key on (title, start_date, batch); a duplicate raises MySQL error 1062
        try {
            $id ? Course::update($id, $d) : Course::create($d);
        } catch (PDOException $e) {
            if (self::isDuplicate($e)) {
                flash_set('error', 'This course already exists (same title, start date and batch). Change one of them or edit the existing course.');
                $id ? redirect('courses/edit', ['id' => $id]) : redirect('courses/create');
                return;
            }
            throw $e;
        }
        flash_set('success', 'Course saved.');
        redirect('courses/index');
    }

    public function delete(): void
    {
        require_role('admin');
        if (!is_post()) {
            not_found();
        }
        try {
            Course::delete((int)post('id'));
            flash_set('success', 'Course deleted.');
        } catch (PDOException $e) {
            flash_set('error', 'Cannot delete: certificates exist for this course.');
        }
        redirect('courses/index');
    }

    /** Trim and collapse repeated spaces. */
    private static function clean(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', $s) ?? $s);
    }

    /** MySQL error 1062 = duplicate entry. */
    private static function isDuplicate(PDOException $e): bool
    {
        return (int)($e->errorInfo[1] ?? 0) === 1062;
    }
}