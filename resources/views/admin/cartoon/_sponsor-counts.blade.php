<div class="card mb-3 ct-section" id="ct-counts">
    <div class="card-header"><h3><i data-lucide="bar-chart-3" class="lucide-icon"></i> Sponsor Counts</h3></div>
    @if ($sponsors->isEmpty())
        <div class="card-body text-muted" style="font-size:13px">Add a sponsor to count its cartoons.</div>
    @else
        <div class="table-wrap">
            <table class="table ct-counts">
                <thead>
                    <tr>
                        <th>Sponsor</th>
                        <th style="text-align:right">Main</th>
                        <th style="text-align:right">Co</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sponsors as $sponsor)
                        <tr>
                            <td>{{ $sponsor->name }}</td>
                            <td style="text-align:right">{{ number_format($sponsorCounts[$sponsor->id]['main'] ?? 0) }}</td>
                            <td style="text-align:right">{{ number_format($sponsorCounts[$sponsor->id]['co'] ?? 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
