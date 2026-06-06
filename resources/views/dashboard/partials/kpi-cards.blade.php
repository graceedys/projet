<div class="row g-4 mb-4">

    @foreach($kpis as $kpi)

        @php
            $title = $kpi['title'] ?? '-';
            $value = $kpi['value'] ?? 0;
            $url = $kpi['url'] ?? '#';

            $color = 'cs-kpi-green';
            $icon = 'bi-folder-fill';

            $lowerTitle = mb_strtolower($title);

            if (
                str_contains($lowerTitle, 'attente') ||
                str_contains($lowerTitle, 'échéance') ||
                str_contains($lowerTitle, 'instruction')
            ) {
                $color = 'cs-kpi-yellow';
                $icon = 'bi-hourglass-split';
            }

            if (
                str_contains($lowerTitle, 'retard')
            ) {
                $color = 'cs-kpi-red';
                $icon = 'bi-exclamation-triangle-fill';
            }

            if (
                str_contains($lowerTitle, 'clôtur') ||
                str_contains($lowerTitle, 'décision')
            ) {
                $color = 'cs-kpi-red';
                $icon = 'bi-check-circle-fill';
            }
        @endphp

        <div class="col-md-6 col-xl-4">

            <a href="{{ $url }}"
               class="text-decoration-none">

                <div class="cs-kpi-card {{ $color }}">

                    <div class="cs-kpi-header">

                        <div class="cs-kpi-title">
                            {{ $title }}
                        </div>

                        <div class="cs-kpi-icon">
                            <i class="bi {{ $icon }}"></i>
                        </div>

                    </div>

                    <div class="cs-kpi-value">
                        {{ number_format((float) $value, 0, ',', ' ') }}
                    </div>

                </div>

            </a>

        </div>

    @endforeach

</div>