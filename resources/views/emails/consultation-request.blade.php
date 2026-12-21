<h1>New website inquiry</h1>

<p><strong>Name:</strong> {{ $consultationRequest->name }}</p>
<p><strong>Contact:</strong> {{ $consultationRequest->contact }}</p>
<p><strong>Interested in:</strong> {{ $interestLabel }}</p>

<p><strong>Message:</strong></p>
<p style="white-space: pre-line">{{ $consultationRequest->message }}</p>
