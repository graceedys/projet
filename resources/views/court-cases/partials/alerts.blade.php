@if(!empty($alerts))
    <div class="row g-3 mb-4">
        @foreach($alerts as $alert)
            <div class="col-md-4">
                <div class="alert alert-{{ $alert['level'] }} mb-0 h-100">
                    <div class="fw-semibold">{{ $alert['title'] }}</div>
                    <div>{{ $alert['message'] }}</div>
                </div>
            </div>
        @endforeach
    </div>
@endif
