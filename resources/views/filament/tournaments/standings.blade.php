{{-- Onglet « Classement » d'un tournoi : poules puis tableau final. --}}
@php use App\Filament\Resources\Tournaments\Pages\TournamentStandings; @endphp

<x-filament-panels::page>
    @if ($tournament->winner)
        <div class="golmy-winner">
            <x-filament::icon icon="heroicon-o-trophy" class="golmy-winner-icon" />
            <div>
                <div class="golmy-winner-label">Vainqueur</div>
                <div class="golmy-winner-name">{{ $tournament->winner->name }}</div>
            </div>
        </div>
    @endif

    @forelse ($groups as $group => $rows)
        <x-filament::section :heading="$group !== '' ? 'Poule '.$group : 'Classement'">
            <div class="golmy-scroll">
                <table class="golmy-standings">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th class="golmy-team">Équipe</th>
                            <th title="Matchs joués">J</th>
                            <th title="Gagnés">G</th>
                            <th title="Nuls">N</th>
                            <th title="Perdus">P</th>
                            <th title="Buts pour">BP</th>
                            <th title="Buts contre">BC</th>
                            <th title="Différence de buts">Diff.</th>
                            <th title="Points">Pts</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr @class(['golmy-qualified' => $row->rank <= $qualifiers])>
                                <td>{{ $row->rank }}</td>
                                <td class="golmy-team">{{ $row->team->name }}</td>
                                <td>{{ $row->played }}</td>
                                <td>{{ $row->won }}</td>
                                <td>{{ $row->drawn }}</td>
                                <td>{{ $row->lost }}</td>
                                <td>{{ $row->goalsFor }}</td>
                                <td>{{ $row->goalsAgainst }}</td>
                                <td>{{ $row->goalDifference() > 0 ? '+' : '' }}{{ $row->goalDifference() }}</td>
                                <td class="golmy-points">{{ $row->points }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($qualifiers)
                <p class="golmy-legend">En bleu : qualifiés pour la phase finale ({{ $qualifiers }} par poule).</p>
            @endif
        </x-filament::section>
    @empty
        @if ($knockout->isEmpty())
            <x-filament::section>
                <p>Aucune équipe inscrite pour le moment.</p>
            </x-filament::section>
        @endif
    @endforelse

    @if ($knockout->isNotEmpty())
        <x-filament::section heading="Phase finale">
            <div class="golmy-bracket">
                @foreach ($knockout as $phase => $games)
                    <div class="golmy-bracket-round">
                        <h3>{{ $phase }}</h3>
                        @foreach ($games as $game)
                            @php $winner = $game->winnerTeamId(); @endphp
                            <div class="golmy-bracket-game">
                                <div @class(['golmy-win' => $winner && $winner === $game->home_team_id])>{{ $game->homeTeam?->name ?? 'À déterminer' }}</div>
                                <div @class(['golmy-win' => $winner && $winner === $game->away_team_id])>{{ $game->awayTeam?->name ?? 'À déterminer' }}</div>
                                <div class="golmy-bracket-score">{{ TournamentStandings::scoreLine($game) }}</div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    @endif

    <p class="golmy-legend">
        Points : victoire {{ $tournament->points_win }}, nul {{ $tournament->points_draw }}, défaite {{ $tournament->points_loss }}.
        Départage : points, différence de buts, buts marqués, puis confrontation directe.
    </p>
</x-filament-panels::page>
