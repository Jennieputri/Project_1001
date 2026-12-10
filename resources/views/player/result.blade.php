<x-layout title="Hasil kuismu" script="result">
    <header class="site-header">
        <x-logo :href="route('player.result')" />
        <form method="post" action="{{ route('player.leave') }}">
            @csrf
            <button class="text-link" type="submit">Selesai dan keluar</button>
        </form>
    </header>
    <main id="content">
        <section class="stage score-stage" data-result data-endpoint="{{ route('ajax.standing') }}" data-room-status="{{ $room->status->value }}">
            <div>
                <p class="stage__room">{{ $room->title }}</p>
                <h1 class="visually-hidden">Hasil {{ $player->participant_name }}</h1>
                <p class="score-stage__points">
                    <span data-count-up="{{ $player->points }}">{{ number_format($player->points, 0, ',', '.') }}</span>
                    <small>poin untuk {{ $player->participant_name }}</small>
                </p>
            </div>
            <dl class="score-facts">
                <div>
                    <dt data-rank-label>{{ $room->isCompleted() ? 'Peringkat akhir' : 'Peringkat sementara' }}</dt>
                    <dd><span data-rank>{{ $standing['rank'] }}</span> dari <span data-player-count>{{ $standing['player_count'] }}</span></dd>
                </div>
                <div><dt>Jawaban benar</dt><dd>{{ $player->score }} dari {{ $room->question_count }}</dd></div>
                <div><dt>Rata-rata waktu</dt><dd>{{ number_format($averageSeconds, 1, ',', '.') }} detik</dd></div>
                <div><dt>Beruntun terbaik</dt><dd>{{ $player->best_streak }}</dd></div>
            </dl>
            <x-strands class="stage__strands" />
        </section>
        <section class="review" aria-labelledby="review-title">
            <div class="review__head"><h2 id="review-title">Pembahasan</h2></div>
            <ol>
                @forelse ($review as $item)
                    <li @class(['review__item', 'review__item--correct' => $item['is_correct']])>
                        <span class="review__mark"><x-icon :name="$item['is_correct'] ? 'check' : 'cross'" /><span class="visually-hidden">{{ $item['is_correct'] ? 'Benar' : 'Salah' }}</span></span>
                        <div>
                            <h3>{{ $item['question'] }}</h3>
                            <div class="review__answers">
                                @if (! $item['is_correct'])
                                    @if ($item['selected_option'])
                                        <p><span class="port" data-core="{{ $item['selected_option'] }}">{{ $item['selected_option'] }}</span><span>Jawabanmu: {{ $item['selected_text'] }}</span></p>
                                    @else
                                        <p><x-icon name="clock" /><span>Waktu habis sebelum kamu menjawab</span></p>
                                    @endif
                                @endif
                                <p><span class="port" data-core="{{ $item['correct_option'] }}">{{ $item['correct_option'] }}</span><strong>{{ $item['correct_text'] }}</strong></p>
                            </div>
                            @if ($item['explanation'])
                                <p class="review__note">{{ $item['explanation'] }}</p>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="empty-state"><strong>Belum ada jawaban</strong><span>Kuis ditutup pemandu sebelum kamu menjawab soal pertama.</span></li>
                @endforelse
            </ol>
        </section>
    </main>
</x-layout>
