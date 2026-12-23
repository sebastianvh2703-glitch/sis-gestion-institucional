<footer class="siagie-signatures">
    <div>
        <span class="signature-line"></span>
        <strong>Director(a)</strong>
        <small>{{ $report['header']['institution'] }}</small>
    </div>
    <div>
        <span class="signature-line"></span>
        <strong>{{ $secondSignatureLabel }}</strong>
        <small>{{ $secondSignatureName ?: 'Nombre y firma' }}</small>
    </div>
</footer>
