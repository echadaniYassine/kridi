<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\MemberReport;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Owner only: what one member of the team did, on screen or as a report. */
class TeamMemberController extends Controller
{
    public function show(Request $request, User $member): View
    {
        $report = $this->report($request, $member);

        return view('team.member', [
            'member' => $member,
            'report' => $report,
            'totals' => $report->totals(),
            'series' => $report->series(),
            'lines' => $report->transactions()
                ->with(['customer' => fn ($q) => $q->withTrashed()])
                ->latest('occurred_at')->latest('id')
                ->paginate(15)->withQueryString(),
            'log' => ActivityLog::query()
                ->where('user_id', $member->id)
                ->latest('created_at')->latest('id')
                ->limit(15)->get(),
        ]);
    }

    /** Excel-friendly CSV: UTF-8 with BOM, ";" separator (what French Excel expects). */
    public function csv(Request $request, User $member): StreamedResponse
    {
        $report = $this->report($request, $member);

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}");
            fputcsv($out, [__('Date'), __('Client'), __('Téléphone'), __('Type'), __('Montant').' ('.__('DH').')', __('Note')], ';');

            $report->transactions()
                ->with(['customer' => fn ($q) => $q->withTrashed()])
                ->oldest('occurred_at')->oldest('id')
                ->chunk(500, function ($lines) use ($out) {
                    foreach ($lines as $line) {
                        $signed = $line->type === TransactionType::Credit ? $line->amount : '-'.$line->amount;
                        fputcsv($out, [
                            $line->occurred_at->format('Y-m-d H:i'),
                            $line->customer?->name,
                            $line->customer?->phone_display,
                            $line->type->label(),
                            str_replace('.', ',', $signed),
                            $line->note,
                        ], ';');
                    }
                });

            fclose($out);
        }, $report->fileName('csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** One-page summary plus every line, as a PDF. */
    public function pdf(Request $request, User $member): Response
    {
        $report = $this->report($request, $member);

        $tempDir = storage_path('framework/cache/mpdf');
        File::ensureDirectoryExists($tempDir);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 14,
            'margin_bottom' => 14,
            'tempDir' => $tempDir,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        $mpdf->SetTitle(__('Rapport').' · '.$member->name);
        $mpdf->WriteHTML(view('team.report-pdf', [
            'member' => $member,
            'shop' => $request->user()->shop,
            'report' => $report,
            'totals' => $report->totals(),
            'lines' => $report->transactions()
                ->with(['customer' => fn ($q) => $q->withTrashed()])
                ->oldest('occurred_at')->oldest('id')
                ->get(),
            'isRtl' => app()->getLocale() === 'ar',
            'money' => fn ($amount) => Money::format($amount, "\u{00A0}"),
        ])->render());

        return response($mpdf->Output('', Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$report->fileName('pdf').'"',
        ]);
    }

    private function report(Request $request, User $member): MemberReport
    {
        Gate::authorize('manage-team');
        abort_unless($member->shop_id === $request->user()->shop_id, 404);

        return MemberReport::fromRequest($member, $request->query('range'));
    }
}
