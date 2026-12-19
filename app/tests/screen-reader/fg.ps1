Add-Type @"
using System;
using System.Text;
using System.Runtime.InteropServices;
public static class Fg {
  [DllImport("user32.dll")] public static extern IntPtr GetForegroundWindow();
  [DllImport("user32.dll")] public static extern bool SetForegroundWindow(IntPtr h);
  [DllImport("user32.dll")] public static extern bool BringWindowToTop(IntPtr h);
  [DllImport("user32.dll")] public static extern bool ShowWindow(IntPtr h, int c);
  [DllImport("user32.dll")] public static extern bool IsIconic(IntPtr h);
  [DllImport("user32.dll")] public static extern uint GetWindowThreadProcessId(IntPtr h, out uint pid);
  [DllImport("kernel32.dll")] public static extern uint GetCurrentThreadId();
  [DllImport("user32.dll")] public static extern bool AttachThreadInput(uint a, uint b, bool f);
  [DllImport("user32.dll", CharSet=CharSet.Unicode)] public static extern int GetWindowText(IntPtr h, StringBuilder s, int n);
  public delegate bool EnumProc(IntPtr h, IntPtr l);
  [DllImport("user32.dll")] public static extern bool EnumWindows(EnumProc p, IntPtr l);
  [DllImport("user32.dll")] public static extern bool IsWindowVisible(IntPtr h);
  [DllImport("user32.dll")] public static extern void keybd_event(byte vk, byte sc, uint f, UIntPtr e);
  public static string Title(IntPtr h) { var s = new StringBuilder(512); GetWindowText(h, s, 512); return s.ToString(); }
  public static IntPtr Find(string prefix) {
    IntPtr found = IntPtr.Zero;
    EnumWindows((h, l) => { if (IsWindowVisible(h) && Title(h).StartsWith(prefix)) { found = h; return false; } return true; }, IntPtr.Zero);
    return found;
  }
  public static bool Activate(IntPtr h) {
    if (IsIconic(h)) ShowWindow(h, 9);
    uint pid; uint fgThread = GetWindowThreadProcessId(GetForegroundWindow(), out pid);
    uint me = GetCurrentThreadId();
    AttachThreadInput(me, fgThread, true);
    BringWindowToTop(h); SetForegroundWindow(h);
    AttachThreadInput(me, fgThread, false);
    if (GetForegroundWindow() != h) { keybd_event(0x12, 0, 0, UIntPtr.Zero); keybd_event(0x12, 0, 2, UIntPtr.Zero); SetForegroundWindow(h); }
    return GetForegroundWindow() == h;
  }
}
"@
# Line protocol on stdin: "title" -> foreground title; "activate <prefix>" -> ok/fail
while ($null -ne ($line = [Console]::In.ReadLine())) {
  if ($line -eq 'title') {
    $h = [Fg]::GetForegroundWindow(); $p = 0; [void][Fg]::GetWindowThreadProcessId($h, [ref]$p)
    $name = (Get-Process -Id $p -ErrorAction SilentlyContinue).ProcessName
    [Console]::Out.WriteLine("$name|" + [Fg]::Title($h))
  } elseif ($line.StartsWith('activate ')) {
    $h = [Fg]::Find($line.Substring(9))
    if ($h -eq [IntPtr]::Zero) { [Console]::Out.WriteLine('fail|notfound') } else { if ([Fg]::Activate($h)) { [Console]::Out.WriteLine('ok|') } else { [Console]::Out.WriteLine('fail|notforeground') } }
  }
  [Console]::Out.Flush()
}
