param(
  [Parameter(Mandatory)] [string]$Plan,     # docs/implementation/<file>.md
  [Parameter(Mandatory)] [string[]]$Items,  # task numbers (2, 3) or Review items (R1)
  [Parameter(Mandatory)] [string]$OutDir    # Claude's scratchpad
)
# SD coordinated by Claude: per item one fresh implementer conversation, then one fresh reviewer
# conversation. Stops at the first item that is not done or not approved.
$runAg = Join-Path $PSScriptRoot 'run-ag.ps1'
New-Item -ItemType Directory -Force -Path $OutDir | Out-Null  # run-ag.ps1 resolves OutDir and fails if it is missing
function Read-AgResponse([string]$Path) {
  # AG sometimes emits the JSON twice (pretty, then one line), or glued to the end of a prose line
  # ("...sesuai skema.{...}"); fall back to the last line that parses from its first '{'.
  if (-not (Test-Path $Path)) { return $null }
  try { return Get-Content $Path -Raw | ConvertFrom-Json } catch { }
  $found = $null
  foreach ($line in Get-Content $Path) {
    $t = $line.Trim(); $i = $t.IndexOf('{')
    if ($i -lt 0 -or -not $t.EndsWith('}')) { continue }
    try { $found = $t.Substring($i) | ConvertFrom-Json } catch { }
  }
  return $found
}
# Ancestry check done here, not by AG: AG sometimes backgrounds even instant git commands and then hangs until --print-timeout.
$base = (ssh -p 22222 vmtest "git -C ~/test/mbp rev-parse mainchk").Trim()
git merge-base --is-ancestor $base HEAD
if ($LASTEXITCODE -ne 0) { "STOP: mainchk $base on the VM is not an ancestor of HEAD"; return }
"base mainchk = $base (ancestor of HEAD)"
foreach ($item in $Items) {
  $label = if ($item -match '^R\d+$') { $item } else { "Task $item" }
  $verb = if ($item -match '^R\d+$') { "Selesaikan butir Review $item" } else { "Kerjakan $label" }
  $slug = ($label -replace ' ', '').ToLower()
  "=== $label implementer"
  & $runAg -Name "$slug-impl" -OutDir $OutDir -Prompt "Pakai skill ag-execute. Rencana: $Plan. $verb."
  $impl = Read-AgResponse (Join-Path $OutDir "ag-$slug-impl.response.json")
  if (-not $impl -or $impl.status -ne 'done') { "STOP: $label implementer status=$($impl.status)"; break }
  "=== $label reviewer"
  # The reviewer only reads; send the branch to the VM here so AG runs one ssh command instead of bundle + scp.
  $branch = git branch --show-current
  git bundle create -q .git/ag.bundle "$base..$branch"
  if ($LASTEXITCODE -eq 0) { scp -q -P 22222 .git/ag.bundle vmtest:/tmp/ag.bundle }
  if ($LASTEXITCODE -ne 0) { "STOP: could not send the bundle to the VM before review"; break }
  & $runAg -Name "$slug-review" -OutDir $OutDir -Schema '.agents/skills/ag-execute/review-schema.json' `
    -Prompt "Pakai skill ag-execute. Rencana: $Plan. Review $label."
  $rev = Read-AgResponse (Join-Path $OutDir "ag-$slug-review.response.json")
  $important = @($rev.findings | Where-Object { $_.severity -eq 'Penting' }).Count
  if (-not $rev -or $rev.verdict -ne 'approve' -or $important -gt 0) {
    "STOP: $label review verdict=$($rev.verdict) penting=$important"; break
  }
}
'=== done'
