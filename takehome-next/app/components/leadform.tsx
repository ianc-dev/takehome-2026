'use client';
import React, { useState } from 'react';
import "../styles/leadform.css";

export default function LeadForm() {
    // Set state for our form data
    const [formData, setFormData] = useState({
        first_name: '',
        last_name: '',
        email: '',
        phone: '',
        country: '',
        dob: '',
        terms: false
    });

    const [status, setStatus] = useState<'idle' | 'loading' | 'success' | 'error'>('idle');
    const [message, setMessage] = useState('');

    // Handle any changes in the form and put it in state
    const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
        const { name, value, type } = e.target;
        const checked = (e.target as HTMLInputElement).checked;

        setFormData(prev => ({
            ...prev,
            [name]: type === 'checkbox' ? checked : value
        }));
    };

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setStatus('loading');

        // Validate form data
        if (!formData.first_name || !formData.last_name || !formData.email) {
            setStatus('error');
            setMessage('Please fill in all required fields.');
            return;
        }

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(formData.email)) {
            setStatus('error');
            setMessage('Please enter a valid email address.');
            return;
        }

        if (formData.phone) {
            if (/\D/.test(formData.phone)) {
                setStatus('error');
                setMessage('Please enter a valid phone number');
                return;
            }
            if (formData.phone.trim().length !== 10) {
                setStatus('error');
                setMessage('Please enter a valid phone number.');
                return;
            }
        }

        if (formData.dob) {
            const today = new Date();
            const dobToDate = new Date(formData.dob);

            if (dobToDate.getTime() >= today.setHours(0,0,0,0)) {
                setStatus('error');
                setMessage('Please enter a valid date of birth.');
                return;
            }
        }

        if (!formData.terms) {
            setStatus('error');
            setMessage('You must agree to the Terms and Conditions and Privacy Policy.');
            return;
        }

        // Send form data to our WordPress DB
        try {
            const url = process.env.NEXT_PUBLIC_WP_API_URL;

			if (url) {
				const response = await fetch(url, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
					},
					body: JSON.stringify(formData),
				});

				const result = await response.json();

				if (response.ok) {
					setStatus('success');
					setMessage(result.message || 'Success!');
					// Reset form
					setFormData({
						first_name: '', last_name: '', email: '',
						phone: '', country: '', dob: '', terms: false
					});
				} else {
					setStatus('error');
					setMessage(result.message || 'Something went wrong.');
				}
			}
        } catch (error) {
            setStatus('error');
            setMessage('Failed to connect to the server.');
        }
    };

    return (
        <div className="clc-form">
            <div className="submit-message">
                <h2>Submit Your Application</h2>
            </div>

            {/* Status Messages */}
            {status === 'success' && <div className="clc-form-message success">{message}</div>}
            {status === 'error' && <div className="clc-form-message error">{message}</div>}

            <div className="clc-outer">
                <div className="clc-container">
                    <div className="clc-inner">
                        <div className="clc-top-wrapper">
                            <h3>Personal Information</h3>
                            <h5>Please fill in all mandatory fields</h5>
                        </div>
                        <form onSubmit={handleSubmit} className="clc-form-container" >
                            <div className="clc-form-fields">
                                <div className="clc-field-group">
                                    <input
                                        type="text"
                                        name="first_name"
                                        placeholder="*First Name"
                                        value={formData.first_name}
                                        onChange={handleChange}
                                        required
                                    />
                                </div>

                                <div className="clc-field-group">
                                    <input
                                        type="text"
                                        name="last_name"
                                        placeholder="*Last Name"
                                        value={formData.last_name}
                                        onChange={handleChange}
                                        required
                                    />
                                </div>

                                <div className="clc-field-group">
                                    <input
                                        type="email"
                                        name="email"
                                        placeholder="*Email"
                                        value={formData.email}
                                        onChange={handleChange}
                                        required
                                    />
                                </div>

                                <div className="clc-field-group">
                                    <input
                                        type="tel"
                                        name="phone"
                                        placeholder="Phone Number"
                                        value={formData.phone}
                                        onChange={handleChange}
                                    />
                                </div>

                                <div className="clc-field-group country">
                                    <select
                                        name="country"
                                        value={formData.country}
                                        onChange={handleChange}
                                        aria-label="Country"
                                    >
                                        <option value="">Choose Country</option>
                                        <option value="US">United States</option>
                                        <option value="CA">Canada</option>
                                        <option value="UK">United Kingdom</option>
                                        <option value="AU">Australia</option>
                                        <option value="DE">Germany</option>
                                        <option value="FR">France</option>
                                    </select>
                                </div>

                                <div className="clc-field-group dob">
                                <input
                                    type="text"
                                    name="dob"
                                    placeholder="Date of Birth"
                                    value={formData.dob}
                                    onChange={handleChange}
                                    onFocus={(e) => e.target.type = 'date'}
                                    />
                                </div>
                            </div>

                            <hr/>

                            {/* Terms */}
                            <div className="clc-field-group tos">
                                <input
                                type="checkbox"
                                name="terms"
                                aria-label="Terms Checkbox"
                                checked={formData.terms}
                                onChange={handleChange}
                                />
                                <label >
                                    <label>I have read and agree to the <span>Terms and Conditions</span> and the <span>Privacy Policy</span>
                                    </label>
                                </label>
                            </div>

                            {/* Submit Button */}
                            <button 
                                className="clc-submit-btn"
                                type="submit" 
                                disabled={status === 'loading'}
                            >
                            {status === 'loading' ? 'Submitting...' : 'Submit >'}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    );
};
