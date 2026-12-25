@include('Admin.partials.course-workspace')
@include('Admin.partials.transfer-styles')
<div class="main-body"><div class="page-wrapper cc-work" id="cc-work">
    <header class="cc-head">
        <div>
            <span class="cc-kicker">Academic affairs{{ $letters ? ' / Inter-university transfer' : '' }}</span>
            <h1>{{ $letters ? 'Transfer admission letters' : 'Inter-university transfer' }}</h1>
            <p>{{ $letters ? 'Select approved applications to download their letters or export the list.' : 'Review incoming students, check their documents and follow approval decisions.' }}</p>
        </div>
        <a class="cc-button" href="{{ route('inter-transfer.admin', ['session'=>$selectedSession,'search'=>$search,'department'=>$department,'transfer_type'=>$transferType,'payment_status'=>$paymentStatus]+($letters?[]:['letters'=>1])) }}">{{ $letters?'← Applications':'Admission letters →' }}</a>
    </header>
    <div role="status" id="cc-loading" class="cc-muted"></div>
    <div id="cc-list">
        @include('Admin.partials.transfer-results')
    </div>
</div></div>
@include('Admin.partials.academic-list-navigation')
@if($letters)
    @include('Admin.partials.transfer-download')
@endif
