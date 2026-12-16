<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    /** قراءة الإعلانات الموجّهة للمستخدم (أي مستخدم مسجّل). */
    public function news(Request $request): View
    {
        return view('announcements.news', [
            'announcements' => Announcement::visibleTo($request->user())->latest()->paginate(15),
        ]);
    }

    public function index(): View
    {
        $this->authorize('manage', Announcement::class);

        return view('announcements.index', ['announcements' => Announcement::with('author')->latest()->paginate(20)]);
    }

    public function create(): View
    {
        $this->authorize('manage', Announcement::class);

        return view('announcements.form', ['announcement' => new Announcement(['is_published' => true, 'audience' => 'all'])]);
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        Announcement::create($request->validated() + ['created_by' => $request->user()->id]);

        return redirect()->route('announcements.index')->with('success', 'تم حفظ الإعلان.');
    }

    public function edit(Announcement $announcement): View
    {
        $this->authorize('manage', Announcement::class);

        return view('announcements.form', ['announcement' => $announcement]);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($request->validated());

        return redirect()->route('announcements.index')->with('success', 'تم تحديث الإعلان.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $this->authorize('manage', Announcement::class);
        $announcement->delete();

        return redirect()->route('announcements.index')->with('success', 'تم حذف الإعلان.');
    }
}
