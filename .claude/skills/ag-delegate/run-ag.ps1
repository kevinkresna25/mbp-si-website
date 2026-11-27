param(
  [Parameter(Mandatory)] [string]$Name,     # label for output files, e.g. t2-impl
  [Parameter(Mandatory)] [string]$Prompt,   # one line, no double quotes (PowerShell 5.1 breaks them)
  [Parameter(Mandatory)] [string]$OutDir,   # Claude's scratchpad
  [string]$Schema = ".agents/skills/ag-execute/report-schema.json",
  [int]$Attempts = 5,
  [int]$WaitSeconds = 600,
  [int]$ContextLimit = 500000               # 50% of the assumed 1M-token window
)
# One fresh agy -p conversation. Retries only a 503 that left HEAD and the working tree untouched.
# Prints a short summary; the AG response is saved to <OutDir>\ag-<Name>.response.json.
[Console]::OutputEncoding = New-Object System.Text.UTF8Encoding $false  # agy prints UTF-8 (e.g. arrows in logs)
$OutDir = (Resolve-Path $OutDir).Path
Push-Location (git -C $PSScriptRoot rev-parse --show-toplevel)
$head = git rev-parse HEAD
# AG's shell is a terminal: a git pager waits for a key and the command never ends (agy waits until --print-timeout).
$env:GIT_PAGER = 'cat'; $env:PAGER = 'cat'; $env:GIT_TERMINAL_PROMPT = '0'
for ($i = 1; $i -le $Attempts; $i++) {
  $o = Join-Path $OutDir "ag-$Name-$i.jsonl"
  $e = Join-Path $OutDir "ag-$Name-$i.err"
  $agyArgs = @('--model', 'gemini-4-hydrogen-xhigh', '--mode', 'accept-edits', '--print-timeout', '1800s',
               '--output-format', 'stream-json', '--settings', '.claude/skills/ag-delegate/agy-session-settings.json')
  if ($Schema) { $agyArgs += @('--json-schema', $Schema) }
  $agyArgs += @('-p', $Prompt)
  & agy @agyArgs > $o 2> $e
  $code = $LASTEXITCODE
  $untouched = ((git rev-parse HEAD) -eq $head) -and -not (git status --porcelain)
  $is503 = Select-String -Path $e -Pattern 'code 503' -Quiet
  if ($code -eq 3 -and $is503 -and $untouched -and $i -lt $Attempts) {
    "attempt ${i}: 503 before any change, retry in $WaitSeconds s"
    Start-Sleep -Seconds $WaitSeconds
    continue
  }
  break
}
$peak = @{}
foreach ($line in Get-Content $o) {
  $s = ($line | ConvertFrom-Json).step_update
  if ($s -and $s.usage) {
    $c = [int]$s.usage.input_tokens + [int]$s.usage.cache_read_tokens
    if (-not $peak[$s.conversation_id] -or $c -gt $peak[$s.conversation_id]) { $peak[$s.conversation_id] = $c }
  }
}
$last = Get-Content $o -Tail 1
$r = if ($last) { ($last | ConvertFrom-Json).result } else { $null }
"attempts=$i exit=$code status=$($r.status) seconds=$([int]$r.duration_seconds) conversation=$($r.conversation_id)"
foreach ($k in $peak.Keys) {
  $flag = if ($peak[$k] -gt $ContextLimit) { '  WARN: above 50%, next call must be a fresh conversation' } else { '' }
  "context_peak $k = $($peak[$k])$flag"
}
if (Select-String -Path $o -Pattern '"tool_name":"invoke_subagent"' -Quiet) { 'WARN: AG dispatched a subagent (orphaned in -p mode)' }
if ($r.error) { "error: $($r.error)" }
Select-String -Path $e -Pattern 'auto-denied|denied permission' | ForEach-Object { "DENIED: $($_.Line.Trim())" }
'commits:'; git log --oneline "$head..HEAD"
'tree:'; git status --short
$resp = Join-Path $OutDir "ag-$Name.response.json"
Set-Content -Path $resp -Value "$($r.response)" -Encoding utf8
'response:'; $r.response
Pop-Location
