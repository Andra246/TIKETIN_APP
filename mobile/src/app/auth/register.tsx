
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

export default function RegisterScreen() {
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [loading, setLoading] = useState(false);

  const handleRegister = async () => {
    if (!name.trim() || !email.trim() || !password || !confirmPassword) {
      Alert.alert('Perhatian', 'Lengkapi semua data wajib terlebih dahulu.');
      return;
    }

    if (password.length < 8) {
      Alert.alert('Perhatian', 'Password minimal 8 karakter.');
      return;
    }

    if (password !== confirmPassword) {
      Alert.alert('Perhatian', 'Konfirmasi password tidak cocok.');
      return;
    }

    setLoading(true);

    try {
      const response = await fetch(
        `${API_BASE_URL}/api/v1/auth/register`,
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
          },
          body: JSON.stringify({
            name: name.trim(),
            email: email.trim(),
            phone: phone.trim(),
            password,
            confirm_password: confirmPassword,
          }),
        }
      );

      const result = await response.json();

      if (!response.ok || result.status !== 'success') {
        const errorMessage = result.errors
          ? Object.values(result.errors).join('\n')
          : result.message || 'Registrasi gagal.';

        Alert.alert('Registrasi Gagal', errorMessage);
        return;
      }

      Alert.alert(
        'Registrasi Berhasil',
        'Akun berhasil dibuat. Silakan login.',
        [
          {
            text: 'Login Sekarang',
            onPress: () => router.replace('/auth/login'),
          },
        ]
      );
    } catch (error) {
      Alert.alert(
        'Koneksi Gagal',
        'Tidak dapat terhubung ke server. Periksa koneksi dan server backend.'
      );
    } finally {
      setLoading(false);
    }
  };

  return (
    <ScrollView
      style={styles.container}
      contentContainerStyle={styles.content}
      keyboardShouldPersistTaps="handled"
    >
      <TouchableOpacity
        style={styles.backButton}
        onPress={() => router.replace('/')}
      >
        <Text style={styles.backText}>‹ Kembali</Text>
      </TouchableOpacity>

      <View style={styles.header}>
        <Text style={styles.logo}>
          Ticket<Text style={styles.logoAccent}>In.</Text>
        </Text>

        <Text style={styles.title}>Buat Akun Baru</Text>
        <Text style={styles.subtitle}>
          Daftar sekarang dan nikmati pengalaman berburu tiket konser.
        </Text>
      </View>

      <View style={styles.card}>
        <Text style={styles.cardTitle}>Register</Text>
        <Text style={styles.cardSubtitle}>
          Isi informasi berikut untuk membuat akun.
        </Text>

        <Text style={styles.label}>Nama Lengkap *</Text>
        <TextInput
          style={styles.input}
          placeholder="Masukkan nama lengkap"
          placeholderTextColor="#999"
          value={name}
          onChangeText={setName}
        />

        <Text style={styles.label}>Email *</Text>
        <TextInput
          style={styles.input}
          placeholder="Masukkan email"
          placeholderTextColor="#999"
          keyboardType="email-address"
          autoCapitalize="none"
          value={email}
          onChangeText={setEmail}
        />

        <Text style={styles.label}>Nomor Telepon</Text>
        <TextInput
          style={styles.input}
          placeholder="Masukkan nomor telepon"
          placeholderTextColor="#999"
          keyboardType="phone-pad"
          value={phone}
          onChangeText={setPhone}
        />

        <Text style={styles.label}>Password *</Text>
        <TextInput
          style={styles.input}
          placeholder="Minimal 8 karakter"
          placeholderTextColor="#999"
          secureTextEntry
          value={password}
          onChangeText={setPassword}
        />

        <Text style={styles.label}>Konfirmasi Password *</Text>
        <TextInput
          style={styles.input}
          placeholder="Masukkan ulang password"
          placeholderTextColor="#999"
          secureTextEntry
          value={confirmPassword}
          onChangeText={setConfirmPassword}
        />

        <TouchableOpacity
          style={styles.registerButton}
          onPress={handleRegister}
          disabled={loading}
        >
          <LinearGradient
            colors={['#6535d9', '#963ee8']}
            style={styles.gradientButton}
          >
            {loading ? (
              <ActivityIndicator color="#fff" />
            ) : (
              <Text style={styles.registerButtonText}>Daftar</Text>
            )}
          </LinearGradient>
        </TouchableOpacity>

        <View style={styles.loginContainer}>
          <Text style={styles.loginText}>Sudah punya akun? </Text>
          <TouchableOpacity
            onPress={() => router.replace('/auth/login')}
          >
            <Text style={styles.loginLink}>Login</Text>
          </TouchableOpacity>
        </View>
      </View>
    </ScrollView>
  );
}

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
    marginBottom: 25,
  },
  backText: {
    color: '#6535d9',
    fontSize: 15,
    fontWeight: '600',
  },
  header: {
    alignItems: 'center',
    marginBottom: 25,
  },
  logo: {
    fontSize: 34,
    fontWeight: 'bold',
    color: '#6535d9',
    marginBottom: 20,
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
    marginBottom: 22,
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
    marginBottom: 18,
    color: '#263238',
  },
  registerButton: {
    borderRadius: 10,
    overflow: 'hidden',
    marginTop: 8,
  },
  gradientButton: {
    height: 50,
    alignItems: 'center',
    justifyContent: 'center',
  },
  registerButtonText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: 'bold',
  },
  loginContainer: {
    flexDirection: 'row',
    justifyContent: 'center',
    marginTop: 24,
  },
  loginText: {
    color: '#777',
    fontSize: 13,
  },
  loginLink: {
    color: '#6535d9',
    fontWeight: 'bold',
    fontSize: 13,
  },
});
