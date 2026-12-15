<?php

namespace App\Http\Controllers;

use App\Services\SqlDoctor\AiQuota;
use App\Services\SqlDoctor\ReportMarkdown;
use App\Services\SqlDoctor\QueryValidator;
use App\Services\SqlDoctor\DiagnosticService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

final class DiagnosticController extends Controller
{
    public function index()
    {
        return view('doctor');
    }

    public function analyze(Request $request)
    {
        $validator = validator($request->all(), [
            'sql' => ['required', 'string', 'max:4000'],
            'use_ai' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }

            return redirect()->route('doctor.index')
                ->withErrors($validator);
        }

        try {
            $sql = app(QueryValidator::class)->validate(
                $validator->validated()['sql']
            );

            $start = microtime(true);
            $service = app(DiagnosticService::class);

            if ($request->boolean('use_ai')) {
                $result = app(AiQuota::class)->run(
                    $request->ip() ?? 'unknown',
                    fn () => $service->analyze($sql, true)
                );

                if ($result === null) {
                    $result = $service->analyze($sql, false);
                    $result['fallback_reason'] = 'ai_capacity_limited';
                }
            } else {
                $result = $service->analyze($sql, false);
            }

            if ($result['ai_generated']) {
                // A malformed provider response must never hide MySQL evidence.
                try {
                    $result['ai_html'] = ReportMarkdown::render($result['ai_report']);
                } catch (Throwable) {
                    $result['ai_html'] = '';
                }
                if (trim(strip_tags($result['ai_html'])) === '') {
                    $result['ai_generated'] = false;
                    $result['fallback_reason'] = 'invalid_report';
                }
            }

            $result['duration_ms'] = round(
                (microtime(true) - $start) * 1000, 2
            );

            if ($request->expectsJson()) {
                return response()->json(['html' => view('report', compact('result'))->render()]);
            }

            return view('doctor', [
                'result' => $result,
                'sql' => $request->input('sql'),
                'useAi' => $request->boolean('use_ai'),
            ]);

        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return redirect()->route('doctor.index')
                ->withErrors(['sql' => $e->getMessage()]);

        } catch (Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Diagnostic unavailable. Check the table and column names or try again.'], 503);
            }

            return redirect()->route('doctor.index')
                ->withErrors([
                    'sql' => 'Diagnostic unavailable. Please try again.'
                ]);
        }
    }
}
