param(
    [string]$PhpBinary = 'D:\XamPP\php\php.exe',
    [string]$SourceRoot = ''
)
$ErrorActionPreference = 'Stop'
$pluginRoot = [System.IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..\..'))
$outputDir = Join-Path $pluginRoot 'reports\t3'
[System.IO.Directory]::CreateDirectory($outputDir) | Out-Null
$checks = [System.Collections.Generic.List[object]]::new()
function Invoke-Check([string]$Name, [string[]]$Arguments, [string]$Scope) {
    $result = @(& $PhpBinary @Arguments 2>&1)
    $exitCode = $LASTEXITCODE
    $checks.Add([pscustomobject]@{
        name = $Name; scope = $Scope; exit_code = $exitCode
        status = $(if ($exitCode -eq 0) { 'PASS' } elseif ($exitCode -eq 2) { 'BLOCKED' } else { 'FAIL' })
        output = ($result -join "`n")
    })
    Write-Output "$Name : exit $exitCode"
}
Get-ChildItem -LiteralPath $pluginRoot -Filter '*.php' -Recurse | ForEach-Object {
    Invoke-Check ('lint:' + $_.FullName.Substring($pluginRoot.Length + 1)) @('-l', $_.FullName) 'SYNTAX_ONLY'
}
Invoke-Check 'T2 runner' @((Join-Path $pluginRoot 'tests\run.php')) 'T2_SIMULATION_READ_COUNTS_NOT_EXIT_ALONE'
Invoke-Check 'T3 runner' @((Join-Path $PSScriptRoot 'run.php')) 'T3_CONTRACT_READ_COUNTS_NOT_EXIT_ALONE'
foreach ($case in @('denied', 'missing', 'invalid', 'valid', 'get')) {
    Invoke-Check "T2 guard:$case" @((Join-Path $pluginRoot 'tests\sandbox-guard.php'), $case) 'WP_API_STUB_NOT_LIVE'
    Invoke-Check "T3 guard:$case" @((Join-Path $PSScriptRoot 'read-guard.php'), $case) 'WP_API_STUB_NOT_LIVE'
}
Invoke-Check 'T2 demo' @((Join-Path $pluginRoot 'bin\demo.php')) 'SIMULATED_RECORDS_AND_EMAIL'
if ($SourceRoot) {
    Invoke-Check 'Source contract' @((Join-Path $PSScriptRoot 'source-contract.php'), $SourceRoot) 'STATIC_AND_ACTUAL_YL_PURE_FUNCTION'
}
Invoke-Check 'No implicit WordPress bootstrap' @((Join-Path $pluginRoot 'bin\t3-inspect.php')) 'EXPECTED_BLOCKED_WITHOUT_WP'
$t2 = Get-Content -LiteralPath (Join-Path $pluginRoot 'reports\test-results.json') -Raw | ConvertFrom-Json
$t3 = Get-Content -LiteralPath (Join-Path $outputDir 'test-results.json') -Raw | ConvertFrom-Json
$report = [ordered]@{
    executed_at_utc = [DateTime]::UtcNow.ToString('o')
    plugin_root = 'wp-content/plugins/mammart-marketing'
    t2_counts = $t2.counts; t3_counts = $t3.counts
    checks = $checks.ToArray()
    note = 'PASS of a process is not all cases PASS. Read nested counts and scope. No live WordPress tests executed.'
}
$utf8 = [System.Text.UTF8Encoding]::new($false)
[System.IO.File]::WriteAllText((Join-Path $outputDir 'verification.json'), ($report | ConvertTo-Json -Depth 12), $utf8)
if (($checks | Where-Object status -eq 'FAIL').Count -gt 0) { exit 1 }
Write-Output 'Verification completed. Read reports/t3/verification.json and nested counts.'
