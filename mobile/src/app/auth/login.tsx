
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useState } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  StyleSheet,
  Alert,
  ScrollView,
  ActivityIndicator,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { router } from 'expo-router';
import { API_BASE_URL } from '../../constants/api';

export default function LoginScreen() {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [showPassword, setShowPassword] = useState(false);

  // ==========================================
  // LOGIN
  // ==========================================

  const handleLogin = async () => {
    if (!email.trim() || !password) {
      Alert.alert(
        'Perhatian',
        'Email dan password wajib diisi.'
      );
      return;
    }

    setLoading(true);

    try {
      const response = await fetch(
        `${API_BASE_URL}/api/v1/auth/login`,
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
          },
          body: JSON.stringify({
            email: email.trim(),
            password: password,
          }),
        }
      );

      const result = await response.json();

      if (!response.ok || result.status !== 'success') {
        Alert.alert(
          'Login Gagal',
          result.message || 'Email atau password salah.'
        );
        return;
      }

      // Simpan token autentikasi
      await AsyncStorage.setItem(
        'authToken',
        result.data.token
      );

      // Simpan informasi pengguna
      await AsyncStorage.setItem(
        'userData',
        JSON.stringify(result.data.user)
      );

      // Langsung menuju Dashboard Customer
      router.replace('/dashboard');

    } catch (error) {
      console.error('Login Error:', error);

      Alert.alert(
        'Koneksi Gagal',
        'Tidak dapat terhubung ke server. Periksa koneksi internet dan server backend.'
      );
    } finally {
      setLoading(false);
    }
  };

  // ==========================================
  // RENDER
  // ==========================================

  return (
    <ScrollView
      style={styles.container}
      contentContainerStyle={styles.content}
      keyboardShouldPersistTaps="handled"
    >
      {/* BACK BUTTON */}

      <TouchableOpacity
        style={styles.backButton}
        onPress={() => router.replace('/')}
      >
        <Text style={styles.backText}>
          ‹ Kembali
        </Text>
      </TouchableOpacity>

      {/* HEADER */}

      <View style={styles.header}>
        <Text style={styles.logo}>
          Ticket<Text style={styles.logoAccent}>In.</Text>
        </Text>

        <Text style={styles.title}>
          Selamat Datang!
        </Text>

        <Text style={styles.subtitle}>
          Masuk ke akunmu dan temukan konser favoritmu.
        </Text>
      </View>

      {/* LOGIN CARD */}

      <View style={styles.card}>
        <Text style={styles.cardTitle}>
          Login
        </Text>

        <Text style={styles.cardSubtitle}>
          Masukkan email dan password akunmu.
        </Text>

        {/* EMAIL */}

        <Text style={styles.label}>
          Email
        </Text>

        <TextInput
          style={styles.input}
          placeholder="Masukkan email"
          placeholderTextColor="#999"
          keyboardType="email-address"
          autoCapitalize="none"
          autoCorrect={false}
          value={email}
          onChangeText={setEmail}
        />

        {/* PASSWORD */}

        <Text style={styles.label}>
          Password
        </Text>

        <View style={styles.passwordContainer}>
          <TextInput
            style={styles.passwordInput}
            placeholder="Masukkan password"
            placeholderTextColor="#999"
            secureTextEntry={!showPassword}
            autoCapitalize="none"
            value={password}
            onChangeText={setPassword}
          />

          <TouchableOpacity
            onPress={() =>
              setShowPassword(!showPassword)
            }
          >
            <Text style={styles.showPassword}>
              {showPassword ? 'Sembunyi' : 'Lihat'}
            </Text>
          </TouchableOpacity>
        </View>

        {/* LOGIN BUTTON */}

        <TouchableOpacity
          style={[
            styles.loginButton,
            loading && styles.disabledButton,
          ]}
          onPress={handleLogin}
          disabled={loading}
          activeOpacity={0.8}
        >
          <LinearGradient
            colors={['#6535d9', '#963ee8']}
            style={styles.gradientButton}
          >
            {loading ? (
              <ActivityIndicator color="#fff" />
            ) : (
              <Text style={styles.loginButtonText}>
                Masuk
              </Text>
            )}
          </LinearGradient>
        </TouchableOpacity>

        {/* REGISTER LINK */}

        <View style={styles.registerContainer}>
          <Text style={styles.registerText}>
            Belum punya akun?{' '}
          </Text>

          <TouchableOpacity
            onPress={() =>
              router.push('/auth/register')
            }
          >
            <Text style={styles.registerLink}>
              Daftar sekarang
            </Text>
          </TouchableOpacity>
        </View>
      </View>
    </ScrollView>
  );
}

// ==========================================
// STYLES
// ==========================================

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#f8f7fc',
  },

  content: {
    flexGrow: 1,
    justifyContent: 'center',
    padding: 24,
  },

  backButton: {
    marginBottom: 30,
  },

  backText: {
    color: '#6535d9',
    fontSize: 15,
    fontWeight: '600',
  },

  header: {
    alignItems: 'center',
    marginBottom: 30,
  },

  logo: {
    fontSize: 34,
    fontWeight: 'bold',
    color: '#6535d9',
    marginBottom: 25,
  },

  logoAccent: {
    color: '#963ee8',
  },

  title: {
    fontSize: 25,
    fontWeight: 'bold',
    color: '#25204b',
    marginBottom: 8,
  },

  subtitle: {
    fontSize: 14,
    color: '#777',
    textAlign: 'center',
    lineHeight: 21,
  },

  card: {
    backgroundColor: '#fff',
    borderRadius: 20,
    padding: 24,
    elevation: 4,
    shadowColor: '#000',
    shadowOpacity: 0.07,
    shadowRadius: 10,
  },

  cardTitle: {
    fontSize: 24,
    fontWeight: 'bold',
    color: '#25204b',
    marginBottom: 6,
  },

  cardSubtitle: {
    color: '#888',
    fontSize: 13,
    marginBottom: 25,
  },

  label: {
    fontSize: 14,
    fontWeight: '600',
    color: '#333',
    marginBottom: 8,
  },

  input: {
    height: 50,
    borderWidth: 1,
    borderColor: '#e3dff0',
    borderRadius: 10,
    paddingHorizontal: 14,
    marginBottom: 20,
    color: '#263238',
  },

  passwordContainer: {
    height: 50,
    borderWidth: 1,
    borderColor: '#e3dff0',
    borderRadius: 10,
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 14,
    marginBottom: 25,
  },

  passwordInput: {
    flex: 1,
    color: '#263238',
  },

  showPassword: {
    color: '#6535d9',
    fontWeight: '600',
    fontSize: 12,
  },

  loginButton: {
    borderRadius: 10,
    overflow: 'hidden',
  },

  disabledButton: {
    opacity: 0.6,
  },

  gradientButton: {
    height: 50,
    alignItems: 'center',
    justifyContent: 'center',
  },

  loginButtonText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: 'bold',
  },

  registerContainer: {
    flexDirection: 'row',
    justifyContent: 'center',
    marginTop: 25,
    flexWrap: 'wrap',
  },

  registerText: {
    color: '#777',
    fontSize: 13,
  },

  registerLink: {
    color: '#6535d9',
    fontWeight: 'bold',
    fontSize: 13,
  },
});
