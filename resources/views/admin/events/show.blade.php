@extends('layouts.admin')
@section('title', $event->name)
@section('page-title', $event->name)

@section('topbar-actions')
    <a href="{{ route('admin.events.edit', $event) }}" class="btn btn-secondary btn-sm">Edit</a>
    <form method="POST" action="{{ route('admin.events.duplicate', $event) }}" style="display:inline">
        @csrf <button class="btn btn-outline btn-sm"><i data-lucide="copy" class="lucide-icon"></i> Copy</button>
    </form>
    <form method="POST" action="{{ route('admin.events.generate-qr', $event) }}" style="display:inline">
        @csrf <button class="btn btn-outline btn-sm"><i data-lucide="rotate-cw" class="lucide-icon"></i> QR</button>
    </form>
    <a href="{{ route('admin.events.moderators', $event) }}" class="btn btn-outline btn-sm">Moderators</a>
    @unless ($event->isArchived())
        <form method="POST" action="{{ route('admin.events.archive', $event) }}" style="display:inline"
            @if ($event->isLive()) data-confirm="Archive “{{ $event->name }}”?" data-confirm-message="This event is active. Its guest page and vidiwall go offline. Nothing is deleted, and you can restore at any time." data-confirm-button="Archive" @endif>
            @csrf <button class="btn btn-outline btn-sm"><i data-lucide="archive" class="lucide-icon"></i> Archive</button>
        </form>
        <a href="{{ route('vidiwall.show', $event->slug) }}" target="_blank" class="btn btn-gold btn-sm">Vidiwall</a>
    @endunless
@endsection

@section('content')
    @if ($event->isArchived())
        <div class="alert alert-info" style="flex-wrap:wrap">
            <i data-lucide="archive" class="lucide-icon"></i>
            <span style="flex:1;min-width:200px">This event is archived, so guests cannot open it.</span>
            <form method="POST" action="{{ route('admin.events.restore', $event) }}">
                @csrf <button class="btn btn-secondary btn-sm"><i data-lucide="archive-restore" class="lucide-icon"></i> Restore</button>
            </form>
        </div>
    @endif

    
    <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr))">
        <div class="stat-card">
            <div class="stat-label">Pending Fotos</div>
            <div class="stat-value c-red">{{ $event->pending_count }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Approved Fotos</div>
            <div class="stat-value c-green">{{ $event->approved_count }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Uploads</div>
            <div class="stat-value">{{ $event->foto_uploads_count + $event->archived_foto_uploads_count }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Lottery Entries</div>
            <div class="stat-value c-gold">{{ $event->lottery_entries_count }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Votes</div>
            <div class="stat-value c-blue">{{ $event->votes_count }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Members</div>
            <div class="stat-value">{{ $event->memberships_count }}</div>
        </div>
    </div>

    <div class="grid-2" style="gap:16px;margin-bottom:16px">

        
        <div class="card">
            <div class="card-header">
                <h3>QR Code & Links</h3>
            </div>
            <div class="card-body" style="display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap">
                @if ($event->qr_code_path)
                    <div style="text-align:center;flex-shrink:0">
                        <img src="{{ $event->qr_code_url }}"
                            style="width:150px;height:150px;background:#fff;padding:8px;border-radius:10px;display:block">
                        <a href="{{ $event->qr_code_url }}" download class="btn btn-secondary btn-sm"
                            style="margin-top:8px;width:150px;justify-content:center"><i data-lucide="download" class="lucide-icon"></i> Download</a>
                    </div>
                @endif
                <div style="flex:1;min-width:160px">
                    <div class="form-label">Guest URL</div>
                    <div
                        style="background:var(--dark);border:1px solid var(--border);border-radius:8px;padding:8px 12px;font-size:12px;font-family:monospace;margin-bottom:12px;word-break:break-all">
                        {{ $event->getGuestUrl() }}</div>
                    <div class="form-label">Vidiwall URL</div>
                    <div
                        style="background:var(--dark);border:1px solid var(--border);border-radius:8px;padding:8px 12px;font-size:12px;font-family:monospace;margin-bottom:12px;word-break:break-all">
                        {{ url('/screen/' . $event->slug) }}</div>
                    @unless ($event->isArchived())
                    <div style="display:flex;gap:7px;flex-wrap:wrap">
                        <a href="{{ route('event.landing', $event->slug) }}" target="_blank"
                            class="btn btn-outline btn-sm"><i data-lucide="smartphone" class="lucide-icon"></i> Guest Page <i data-lucide="arrow-up-right" class="lucide-icon"></i></a>
                        <a href="{{ route('vidiwall.show', $event->slug) }}" target="_blank" class="btn btn-gold btn-sm"><i data-lucide="monitor-play" class="lucide-icon"></i>
                            Open Vidiwall <i data-lucide="arrow-up-right" class="lucide-icon"></i></a>
                    </div>
                    @endunless
                </div>
            </div>
        </div>

        
        <div class="card">
            <div class="card-header">
                <h3>Module Controls</h3>
            </div>
            <div class="card-body" style="padding:0">
                @foreach ([['fotobomb', '<i data-lucide="camera" class="lucide-icon"></i>', 'Foto Bomb', 'Let guests upload photos for vidiwall'], ['lottery', '<i data-lucide="ticket" class="lucide-icon"></i>', 'Lottery', 'Guests enter the prize draw'], ['voting', '<i data-lucide="trophy" class="lucide-icon"></i>', 'Athlete Vote', 'Vote for athlete of the day'], ['membership', '<i data-lucide="star" class="lucide-icon"></i>', 'Membership', 'Guest community sign-ups'], ['quiz', '<i data-lucide="help-circle" class="lucide-icon"></i>', 'Quiz to Win', 'Fastest correct answer wins'], ['fanclash', '<i data-lucide="swords" class="lucide-icon"></i>', 'Fan Clash', 'Live tug-of-war tap battle'], ['survey', '<i data-lucide="clipboard-list" class="lucide-icon"></i>', 'Fan Survey', 'Questions fans answer on their phone'], ['cartoon', '<i data-lucide="sparkles" class="lucide-icon"></i>', 'AI Cartoon', 'Guests turn a selfie into a sponsor cartoon']] as [$key, $ico, $label, $desc])
                    <div
                        style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid var(--border)">
                        <div>
                            <div style="font-weight:600;font-size:13px">{!! $ico !!} {{ $label }}</div>
                            <div class="text-muted text-xs">{{ $desc }}</div>
                        </div>
                        <label class="toggle">
                            <input type="checkbox" {{ $event->{'module_' . $key} ? 'checked' : '' }}
                                onchange="toggleModule('{{ $key }}',this,{{ $event->id }})">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                @endforeach
                <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px">
                    <div>
                        <div style="font-weight:600;font-size:13px"><i data-lucide="globe" class="lucide-icon"></i> Event Active</div>
                        <div class="text-muted text-xs">Guests can access the event page</div>
                    </div>
                    <span
                        class="badge {{ $event->isLive() ? 'badge-active' : 'badge-inactive' }}">{{ $event->isArchived() ? 'Archived' : ($event->is_active ? 'Active' : 'Inactive') }}</span>
                </div>
            </div>
        </div>

    </div>

    
    @if ($event->module_voting && count($tallies))
        <div class="card mb-3">
            <div class="card-header">
                <h3><i data-lucide="trophy" class="lucide-icon"></i> Live Vote Tallies</h3>
                <div style="display:flex;gap:6px">
                    <a href="{{ route('admin.voting.index', $event) }}" class="btn btn-secondary btn-sm">Full Results</a>
                    @if ($event->voting_closed)
                        <form method="POST" action="{{ route('admin.voting.reopen', $event) }}">@csrf<button
                                class="btn btn-outline btn-sm"><i data-lucide="lock-open" class="lucide-icon"></i> Reopen</button></form>
                    @else
                        <form method="POST" action="{{ route('admin.voting.close', $event) }}">@csrf<button
                                class="btn btn-outline btn-sm"><i data-lucide="lock" class="lucide-icon"></i> Close Voting</button></form>
                    @endif
                </div>
            </div>
            <div class="card-body">
                @php $totalVotes = array_sum(array_column($tallies,'total')); @endphp
                @foreach ($tallies as $i => $t)
                    @php $pct = $totalVotes > 0 ? round(($t['total']/$totalVotes)*100) : 0; @endphp
                    <div style="margin-bottom:12px">
                        <div style="display:flex;justify-content:space-between;margin-bottom:5px;font-size:13px">
                            <span
                                style="font-weight:{{ $i === 0 ? 700 : 400 }}"><i data-lucide="medal" class="lucide-icon" style="color:{{ [0 => '#FFD700', 1 => '#C0C0C0', 2 => '#CD7F32'][$i] ?? '#CD7F32' }}"></i>
                                {{ $t['candidate_name'] }}</span>
                            <span class="text-muted">{{ $t['total'] }} votes · {{ $pct }}%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill {{ $i === 0 ? '' : 'green' }}" style="width:{{ $pct }}%">
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="text-xs text-muted mt-2">Total: {{ $totalVotes }} votes
                    @if ($event->voting_closed)· <i data-lucide="lock" class="lucide-icon"></i> Closed @else· <i data-lucide="lock-open" class="lucide-icon"></i> Open @endif</div>
            </div>
        </div>
    @endif


    
    @if ($onScreen)
        <div class="card mb-3" style="border-color:var(--gold);background:rgba(255,215,0,.04)">
            <div class="card-header">
                <h3><i data-lucide="monitor-play" class="lucide-icon"></i> Currently on Vidiwall</h3>
            </div>
            <div class="card-body" style="display:flex;align-items:center;gap:16px">

                
                @if ($onScreen->isVideo())
                    <video src="{{ $onScreen->video_url }}" poster="{{ $onScreen->thumbnail_url }}"
                        style="width:80px;height:80px;object-fit:cover;border-radius:8px;border:2px solid var(--gold)" muted
                        loop autoplay playsinline></video>
                @else
                    <img src="{{ $onScreen->thumbnail_url }}"
                        style="width:80px;height:80px;object-fit:cover;border-radius:8px;border:2px solid var(--gold)"
                        alt="On screen media">
                @endif

                <div style="flex:1">
                    <div class="font-bold">
                        @if ($onScreen->isVideo())<i data-lucide="clapperboard" class="lucide-icon"></i>@else<i data-lucide="image" class="lucide-icon"></i>@endif
                        {{ $onScreen->uploader_name ?? 'Anonymous' }}
                    </div>
                    @if ($onScreen->isVideo() && $onScreen->video_duration)
                        <div class="text-muted text-sm">
                            Duration: {{ gmdate('i:s', (int) $onScreen->video_duration) }}
                        </div>
                    @endif
                    <div class="text-muted text-sm">
                        On screen since {{ $onScreen->displayed_at?->diffForHumans() }}
                    </div>
                </div>

                <a href="{{ route('admin.player.index', $event) }}" class="btn btn-secondary btn-sm">Player</a>
                <form method="POST" action="{{ route('admin.fotos.remove-from-screen', $onScreen) }}">
                    @csrf
                    <button class="btn btn-danger btn-sm">Skip</button>
                </form>
            </div>
        </div>
    @endif

    
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px">
        <a href="{{ route('admin.fotos.index', $event) }}" class="btn btn-primary">
            Foto Queue @if ($event->pending_count > 0)
                <span
                    style="background:rgba(255,255,255,.2);padding:1px 8px;border-radius:10px;font-size:11px">{{ $event->pending_count }}</span>
            @endif
        </a>
        <a href="{{ route('admin.player.index', $event) }}" class="btn btn-secondary">Vidiwall Player</a>
        <a href="{{ route('admin.lottery.index', $event) }}" class="btn btn-secondary">Lottery</a>
        <a href="{{ route('admin.voting.index', $event) }}" class="btn btn-secondary">Voting</a>
        <a href="{{ route('admin.membership.index', $event) }}" class="btn btn-secondary">Members</a>
        <a href="{{ route('admin.quiz.index', $event) }}" class="btn btn-secondary">Quiz to Win</a>
        <a href="{{ route('admin.fanclash.index', $event) }}" class="btn btn-secondary">Fan Clash</a>
        <a href="{{ route('admin.survey.index', $event) }}" class="btn btn-secondary">Fan Survey</a>
        <a href="{{ route('admin.cartoon.index', $event) }}" class="btn btn-secondary">AI Cartoon</a>
        <a href="{{ route('admin.events.moderators', $event) }}" class="btn btn-outline">Moderators</a>
    </div>

    @php $moderators = $event->moderators; @endphp
    @if ($moderators->count())
        <div class="card mb-3" style="border-color:rgba(99,102,241,.25);background:rgba(99,102,241,.04)">
            <div class="card-header">
                <h3 style="color:#818cf8">Assigned Moderators</h3>
                <a href="{{ route('admin.events.moderators', $event) }}" class="btn btn-ghost btn-sm">Manage</a>
            </div>
            <div style="padding:8px 16px;display:flex;flex-wrap:wrap;gap:10px">
                @foreach ($moderators as $mod)
                    <div
                        style="display:flex;align-items:center;gap:8px;background:var(--dark);border:1px solid var(--border);border-radius:8px;padding:8px 12px">
                        <img src="{{ $mod->avatar_url }}"
                            style="width:28px;height:28px;border-radius:50%;object-fit:cover">
                        <div>
                            <div style="font-size:13px;font-weight:600">{{ $mod->name }}</div>
                            <div class="text-xs text-muted">{{ $mod->email }}</div>
                        </div>
                        <a href="{{ route('moderator.dashboard', $event) }}" target="_blank" class="btn btn-ghost btn-sm"
                            style="padding:3px 8px;font-size:11px">Portal <i data-lucide="arrow-up-right" class="lucide-icon"></i></a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    
    @if ($recentLog->count())
        <div class="card">
            <div class="card-header">
                <h3>Recent Activity</h3>
            </div>
            <div class="card-body" style="padding:10px 16px">
                @foreach ($recentLog as $log)
                    @php $label = str_replace(['.','-','_'],' ',$log->action); @endphp
                    <div class="activity-item">
                        <div class="activity-dot"></div>
                        <div style="flex:1;font-size:12px">
                            <span style="text-transform:capitalize">{{ $label }}</span>
                            @if ($log->meta && isset($log->meta['uploader']))
                                — {{ $log->meta['uploader'] }}
                            @endif
                        </div>
                        <div class="text-xs text-muted">{{ $log->user?->name ?? 'Guest' }} ·
                            {{ $log->created_at->diffForHumans() }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

@endsection
