
class EnsureAdmin
{
public function handle(Request $request, Closure $next)
{
$id = session('admin_user_id') ?? session('admin_id');
$ok = $id && DB::table('users')->where('id', $id)->where('role', 'admin')->exists();

if (!$ok) {
return $request->expectsJson()
? response()->json(['message' => 'Unauthenticated.'], 401)
: redirect()->route('admin.login');
}
return $next($request);
}
}
