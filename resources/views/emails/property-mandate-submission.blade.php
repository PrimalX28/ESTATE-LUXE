<h1>New property mandate submission</h1>

<p><strong>Location:</strong> {{ $submission['location'] }}</p>
<p><strong>Tenure:</strong> {{ $tenureLabel }}</p>
<p><strong>Architect:</strong> {{ $submission['architect'] ?: 'Not provided' }}</p>
<p><strong>Contact email:</strong> {{ $submission['contact_email'] }}</p>

<p><strong>Architectural notes:</strong></p>
<p style="white-space: pre-line">{{ $submission['notes'] }}</p>
