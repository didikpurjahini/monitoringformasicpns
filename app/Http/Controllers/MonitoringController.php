<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MonitoringController extends Controller
{
    public function index()
    {
        $latestPerAgency = DB::table('applicant_stat_snapshots')
            ->select('agency_id', DB::raw('MAX(captured_at) as latest_at'))
            ->groupBy('agency_id');

        $applicantStats = DB::table('applicant_stat_snapshots as snapshots')
            ->joinSub($latestPerAgency, 'latest', function ($join) {
                $join->on('snapshots.agency_id', '=', 'latest.agency_id')
                    ->on('snapshots.captured_at', '=', 'latest.latest_at');
            })
            ->selectRaw('COALESCE(SUM(snapshots.applicants), 0) as applicants')
            ->selectRaw('COALESCE(SUM(snapshots.submitted), 0) as submitted')
            ->first();

        $recentFormations = DB::table('formations')
            ->join('agencies', 'agencies.id', '=', 'formations.agency_id')
            ->select(
                'formations.id',
                'formations.position_name',
                'formations.formation_type',
                'formations.quota',
                'agencies.name as agency_name'
            )
            ->orderByDesc('formations.updated_at')
            ->limit(7)
            ->get();

        $recentSyncRuns = DB::table('sync_runs')
            ->orderByDesc('started_at')
            ->limit(5)
            ->get();

        $latestSync = DB::table('sync_runs')
            ->orderByDesc('started_at')
            ->first();

        return view('monitoring.dashboard', [
            'totalAgencies' => DB::table('agencies')->count(),
            'totalFormations' => DB::table('formations')->count(),
            'totalQuota' => DB::table('formations')->sum('quota'),
            'totalApplicants' => $applicantStats->applicants ?? 0,
            'totalSubmitted' => $applicantStats->submitted ?? 0,
            'latestSnapshotAt' => DB::table('applicant_stat_snapshots')->max('captured_at'),
            'latestSync' => $latestSync,
            'recentFormations' => $recentFormations,
            'recentSyncRuns' => $recentSyncRuns,
        ]);
    }

    public function agencies(Request $request)
    {
        $query = DB::table('agencies')
            ->select('agencies.*')
            ->selectSub(function ($subquery) {
                $subquery->from('applicant_stat_snapshots')
                    ->select('applicants')
                    ->whereColumn('applicant_stat_snapshots.agency_id', 'agencies.id')
                    ->orderByDesc('captured_at')->orderByDesc('id')->limit(1);
            }, 'applicants_count')
            ->selectSub(function ($subquery) {
                $subquery->from('applicant_stat_snapshots')
                    ->select('submitted')
                    ->whereColumn('applicant_stat_snapshots.agency_id', 'agencies.id')
                    ->orderByDesc('captured_at')->orderByDesc('id')->limit(1);
            }, 'submitted_count')
            ->selectSub(function ($subquery) {
                $subquery->from('applicant_stat_snapshots')
                    ->select('captured_at')
                    ->whereColumn('applicant_stat_snapshots.agency_id', 'agencies.id')
                    ->orderByDesc('captured_at')->orderByDesc('id')->limit(1);
            }, 'applicant_captured_at')
            ->selectSub(function ($subquery) {
                $subquery->from('applicant_stat_snapshots')
                    ->select('source_url')
                    ->whereColumn('applicant_stat_snapshots.agency_id', 'agencies.id')
                    ->orderByDesc('captured_at')->orderByDesc('id')->limit(1);
            }, 'applicant_source_url')
            ->selectSub(function ($subquery) {
                $subquery->from('applicant_stat_snapshots')
                    ->select('source_name')
                    ->whereColumn('applicant_stat_snapshots.agency_id', 'agencies.id')
                    ->orderByDesc('captured_at')->orderByDesc('id')->limit(1);
            }, 'applicant_source_name')
            ->selectSub(function ($subquery) {
                $subquery->from('formations')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('formations.agency_id', 'agencies.id');
            }, 'formations_count')
            ->selectSub(function ($subquery) {
                $subquery->from('formations')
                    ->selectRaw('COALESCE(SUM(quota), 0)')
                    ->whereColumn('formations.agency_id', 'agencies.id');
            }, 'quota_total');

        if ($request->filled('q')) {
            $term = trim($request->q);
            $query->where(function ($builder) use ($term) {
                $builder->where('name', 'like', '%' . $term . '%')
                    ->orWhere('external_code', 'like', '%' . $term . '%');
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $agencies = $query->orderBy('name')->paginate(15)->withQueryString();

        // Hitung indikator persaingan dari snapshot pelamar terbaru dan total kuota instansi.
        $agencies->getCollection()->transform(function ($agency) {
            $quota = (int) $agency->quota_total;
            $applicants = (int) $agency->applicants_count;
            $submitted = (int) $agency->submitted_count;

            $agency->applicant_quota_percent = $quota > 0
                ? round(($applicants / $quota) * 100, 2)
                : null;
            $agency->submitted_quota_percent = $quota > 0
                ? round(($submitted / $quota) * 100, 2)
                : null;
            $agency->applicants_per_formation = $quota > 0
                ? round($applicants / $quota, 2)
                : null;

            return $agency;
        });

        $categories = DB::table('agencies')->whereNotNull('category')
            ->where('category', '<>', '')->distinct()->orderBy('category')->pluck('category');

        return view('monitoring.agencies', compact('agencies', 'categories'));
    }

    public function formations(Request $request)
    {
        $query = DB::table('formations')
            ->join('agencies', 'agencies.id', '=', 'formations.agency_id')
            ->select(
                'formations.*',
                'agencies.name as agency_name',
                'agencies.category as agency_category'
            );

        if ($request->filled('q')) {
            $term = trim($request->q);
            $query->where(function ($builder) use ($term) {
                $builder->where('formations.position_name', 'like', '%' . $term . '%')
                    ->orWhere('formations.external_id', 'like', '%' . $term . '%')
                    ->orWhere('agencies.name', 'like', '%' . $term . '%');
            });
        }

        if ($request->filled('type')) {
            $query->where('formations.formation_type', $request->type);
        }

        if ($request->filled('agency')) {
            $query->where('formations.agency_id', $request->agency);
        }

        $formations = $query->orderBy('agencies.name')
            ->orderBy('formations.position_name')
            ->paginate(15)->withQueryString();

        $agencies = DB::table('agencies')->orderBy('name')->pluck('name', 'id');
        $types = DB::table('formations')->select('formation_type')->distinct()
            ->orderBy('formation_type')->pluck('formation_type');

        return view('monitoring.formations', compact('formations', 'agencies', 'types'));
    }

    public function formationDetail($id)
    {
        $formation = DB::table('formations')
            ->join('agencies', 'agencies.id', '=', 'formations.agency_id')
            ->where('formations.id', $id)
            ->select('formations.*', 'agencies.name as agency_name', 'agencies.category as agency_category')
            ->first();

        abort_unless($formation, 404);

        $educations = DB::table('formation_educations')
            ->where('formation_id', $id)->orderBy('education_level')
            ->orderBy('study_program')->get();

        $locations = DB::table('formation_locations')
            ->where('formation_id', $id)->orderBy('province')
            ->orderBy('regency')->get();

        return view('monitoring.formation-detail', compact('formation', 'educations', 'locations'));
    }

    public function syncRuns()
    {
        $syncRuns = DB::table('sync_runs')->orderByDesc('started_at')
            ->paginate(15);

        return view('monitoring.sync-runs', compact('syncRuns'));
    }
}
