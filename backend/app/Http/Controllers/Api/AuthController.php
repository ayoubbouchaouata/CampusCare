<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
class AuthController extends Controller {
    public function register(Request $request) {
        $data=$request->validate([
            'name'=>'required|string|max:255','email'=>'required|email|max:255|unique:users,email',
            'password'=>'required|string|min:8|confirmed','phone'=>'nullable|string|max:30',
            'student_number'=>'nullable|string|max:50|unique:users,student_number'
        ]);
        $role=Role::where('slug','user')->firstOrFail();
        $user=User::create([...$data,'password'=>Hash::make($data['password']),'role_id'=>$role->id,'is_active'=>true]);
        $token=$user->createToken('campuscare-web')->plainTextToken;
        return response()->json(['message'=>'Compte créé.','user'=>$user->load('role'),'token'=>$token],201);
    }
    public function login(Request $request) {
        $data=$request->validate(['email'=>'required|email','password'=>'required|string']);
        $user=User::with('role')->where('email',$data['email'])->first();
        if (!$user || !Hash::check($data['password'],$user->password)) {
            throw ValidationException::withMessages(['email'=>['Identifiants incorrects.']]);
        }
        if (!$user->is_active) return response()->json(['message'=>'Compte désactivé.'],403);
        $token=$user->createToken('campuscare-web')->plainTextToken;
        return response()->json(['user'=>$user,'token'=>$token]);
    }
    public function me(Request $request) { return response()->json($request->user()->load('role','service')); }
    public function logout(Request $request) { $request->user()->currentAccessToken()?->delete(); return response()->json(['message'=>'Déconnexion réussie.']); }
}