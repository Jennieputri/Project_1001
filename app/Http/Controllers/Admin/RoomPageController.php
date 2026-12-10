<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\RoomReport;
use App\Support\QrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RoomPageController extends Controller
{
    public function show(Room $room, QrCode $qrCode): View
    {
        return match ($room->status)
        {
            RoomStatus::Waiting => view('admin.rooms.lobby', [
                'room' => $room,
                'joinUrl' => route('join', $room->room_code),
                'qrCode' => $qrCode->svg(route('join', $room->room_code)),
            ]),
            RoomStatus::Started => view('admin.rooms.live', ['room' => $room]),
            RoomStatus::Completed => view('admin.rooms.results', ['room' => $room]),
        };
    }

    public function export(Request $request, Room $room, RoomReport $report): StreamedResponse
    {
        Log::channel('audit')->info('room_results_exported', [
            'username' => $request->user()->username,
            'room_code' => $room->room_code,
            'ip' => $request->ip(),
        ]);

        $players = $report->rankedPlayers($room);

        return response()->streamDownload(function () use ($players): void
        {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Peringkat', 'Nama', 'Poin', 'Benar', 'Dijawab', 'Rata-rata detik', 'Streak terbaik'], escape: '');

            foreach ($players as $player)
            {
                fputcsv($output, [
                    $player['rank'],
                    $this->neutralizeFormula($player['name']),
                    $player['points'],
                    $player['correct'],
                    $player['answered'],
                    number_format($player['average_ms'] / 1000, 1, '.', ''),
                    $player['best_streak'],
                ], escape: '');
            }

            fclose($output);
        }, "hasil-room-{$room->room_code}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function neutralizeFormula(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
